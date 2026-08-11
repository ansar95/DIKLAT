# Coding Standards — DIKLAT RSUD Daya

Standar coding untuk tim pengembang aplikasi DIKLAT RSUD Daya. Dokumen ini melengkapi [`ARCHITECTURE.md`](./ARCHITECTURE.md) dengan aturan praktis yang wajib diikuti saat implementasi modul operasional.

---

## 1. Filosofi Arsitektur

Aplikasi menggunakan **layered architecture** dengan pemisahan tanggung jawab ketat:

```
Presentation (Livewire/Blade)
    ↓
Validation (FormRequest)
    ↓
Business (Service / Action)
    ↓
Data Access (Repository)
    ↓
Persistence (Model)
    ↓
Side Effects (Event → Listener / Queue / Notification / Mail)
```

Setiap layer hanya berkomunikasi dengan layer di bawahnya atau memicu event — **tidak boleh skip layer**.

---

## 2. Aturan Livewire

### Wajib

- Livewire hanya menangani **state UI**, binding form, dan delegasi ke Service/Action
- Validasi input melalui **FormRequest** (manual instantiate atau `$this->validate()` dengan rules dari Request class)
- Gunakan trait `InteractsWithToast` untuk feedback user
- Gunakan trait `WithPageMeta` untuk title/description konsisten
- Layout: `#[Layout('components.layouts.app')]` atau `->layout('components.layouts.app', ['title' => ...])`

### Larangan

```php
// ❌ SALAH — query langsung di Livewire
public function render()
{
    $applications = Application::where('status', 'submitted')->get();
    return view('...', compact('applications'));
}

// ✅ BENAR — delegasi ke service
public function render()
{
    $applications = $this->applicationService->listSubmitted(
        ListApplicationsDto::fromLivewire($this)
    );
    return view('...', compact('applications'));
}
```

### Pola submit form

```php
public function store(StoreApplicationRequest $request, SubmitApplicationAction $action): void
{
    $dto = CreateApplicationDto::fromRequest($request);
    $application = $action->execute($dto);

    $this->toastSuccess('Pengajuan berhasil disimpan.');
    $this->redirectRoute('applications.index', navigate: true);
}
```

---

## 3. Business Logic — Service & Action

### Service (`app/Services/{Module}/`)

Digunakan untuk:
- Workflow multi-step (create → validate → submit → notify)
- Koordinasi beberapa repository
- Transaksi database (`DB::transaction()`)

```php
final class ApplicationService extends BaseService
{
    public function __construct(
        private ApplicationRepository $applications,
        private SubmitApplicationAction $submitAction,
    ) {}

    public function submit(CreateApplicationDto $dto): Application
    {
        return DB::transaction(function () use ($dto) {
            $application = $this->applications->create($dto->toArray());
            return $this->submitAction->execute($application);
        });
    }
}
```

### Action (`app/Actions/{Module}/`)

Digunakan untuk **satu operasi** dengan tanggung jawab tunggal:

| Action | Tanggung jawab |
|--------|----------------|
| `SubmitApplicationAction` | Ubah status draft → submitted, log review, dispatch event |
| `ApproveApplicationAction` | Ubah status → approved |
| `IssueLetterAction` | Generate nomor surat, render PDF, update status |

Action implements `execute()` dan callable via `__invoke()`.

**Rule of thumb:** Jika operasi bisa dijelaskan dengan satu kalimat verb + noun, buat Action. Jika butuh orkestrasi 2+ action, buat Service.

---

## 4. Repository

### Wajib

- Semua query Eloquent **hanya** di repository
- Extend `BaseRepository`, inject model di constructor
- Bind interface di `RepositoryServiceProvider::$bindings`

```php
// RepositoryServiceProvider.php
public array $bindings = [
    ApplicationRepositoryInterface::class => ApplicationRepository::class,
];
```

### Query kompleks

```php
public function paginateByStatus(ApplicationStatus $status, int $perPage = 15): LengthAwarePaginator
{
    return $this->query()
        ->where('status', $status->value)
        ->with(['applicant', 'workUnit'])
        ->latest('submitted_at')
        ->paginate($perPage);
}
```

### Soft delete

Gunakan metode inherited: `delete()`, `restore()`, `forceDelete()`. Jangan panggil `$model->delete()` di Service — delegasi ke repository.

---

## 5. DTO (Data Transfer Object)

- Immutable preferred (readonly properties PHP 8.3+)
- Extend `BaseDto`
- Factory: `fromArray()`, `fromRequest()`

```php
final readonly class CreateApplicationDto extends BaseDto
{
    public function __construct(
        public string $applicantId,
        public ApplicationType $type,
        public string $title,
        public ?string $purpose = null,
    ) {}

    public function toArray(): array { /* ... */ }
    public static function fromArray(array $data): static { /* ... */ }
}
```

**Jangan** pass Model Eloquent ke Livewire sebagai public property — gunakan DTO atau primitive/id.

---

## 6. FormRequest

- Extend `BaseFormRequest`
- Rules di `rules()`, pesan Indonesia di `messages()`, label field di `attributes()`
- Authorization di `authorize()` — delegate ke Policy jika perlu

```php
public function messages(): array
{
    return [
        'title.required' => 'Judul pengajuan wajib diisi.',
        'start_date.before_or_equal' => 'Tanggal mulai tidak valid.',
    ];
}

public function attributes(): array
{
    return [
        'title' => 'judul pengajuan',
        'work_unit_id' => 'unit kerja',
    ];
}
```

---

## 7. Model & Enum

### Domain model

```php
class Application extends BaseModel
{
    protected function casts(): array
    {
        return [
            'type' => ApplicationType::class,
            'status' => ApplicationStatus::class,
            'metadata' => 'array',
            'start_date' => 'date',
            'submitted_at' => 'datetime',
        ];
    }
}
```

### Enum

- Backed enum string (`ApplicationStatus`, `ApplicationType`)
- Method `label()` untuk UI Indonesia
- Method tambahan (`color()`) untuk badge variant

---

## 8. Event, Listener, Queue

### Event

Extend `BaseEvent`, dispatch dari Action/Service setelah persist sukses:

```php
event(new ApplicationSubmitted($application));
// atau
ApplicationSubmitted::dispatch($application);
```

### Listener

- Listener sync untuk operasi ringan
- Implement `ShouldQueue` untuk operasi berat (generate PDF, kirim email)

```php
class SendApplicationSubmittedNotification implements ShouldQueue
{
    use InteractsWithQueue;

    public function handle(ApplicationSubmitted $event): void
    {
        $event->application->applicant->notify(
            new ApplicationSubmittedNotification($event->application)
        );
    }
}
```

### Queue

- Default connection: `database` (sudah dikonfigurasi di `.env.example`)
- Jalankan worker: `php artisan queue:listen` atau via `composer dev`
- Job idempotent — aman untuk retry

---

## 9. Notification & Mail

### Notification

```
app/Notifications/{Module}/{Name}Notification.php
```

- Channel: `database` untuk in-app (`<x-ui.notification-panel>`)
- Channel: `mail` untuk email ke pemohon
- Payload `toArray()` harus ringkas (title, message, url, icon)

### Mail

```
app/Mail/{Module}/{Name}Mail.php
```

- Gunakan Markdown mailable untuk template email
- Subject dan body dalam Bahasa Indonesia
- From address dari `config/mail.php`

---

## 10. Policy & Authorization

- Extend `BasePolicy`, override method spesifik
- Default deny (`false`) sampai Role & Permission module aktif
- Panggil dari Livewire: `$this->authorize('update', $application)`

---

## 11. Observer

- Side effect **ringan** pada model lifecycle (mis. generate `application_number` on creating)
- **Jangan** taruh business logic kompleks — gunakan Action + Event

---

## 12. Penamaan & Bahasa

| Konteks | Bahasa | Contoh |
|---------|--------|--------|
| Class, method, variable | English | `SubmitApplicationAction` |
| Enum value | English snake | `in_review` |
| UI label, toast, validation | Indonesia | "Pengajuan berhasil disimpan." |
| Route URL | Indonesia kebab | `/pengajuan/izin-penelitian` |
| Route name | English dot | `applications.research` |
| Database table/column | English snake | `application_reviews` |
| Config key | English snake | `master_data` |

---

## 13. Blade & Design System

- Gunakan komponen `<x-ui.*>` — jangan duplikasi markup
- Warna: class Tailwind token (`text-primary`, `bg-secondary`) — bukan hex inline
- Ikon: `blade-heroicons` (`heroicon-o-*`, `heroicon-s-*`)
- Empty state wajib untuk list kosong
- Loading state: `wire:loading` + `<x-ui.spinner>`

---

## 14. Testing

### Expectations

| Layer | Test type | Tool |
|-------|-----------|------|
| Action | Unit | PHPUnit |
| Service | Unit (mock repo) | PHPUnit |
| Repository | Integration | PHPUnit + RefreshDatabase |
| Livewire | Feature | Livewire testing helpers |
| HTTP | Feature | `$this->get()`, `$this->post()` |

### Contoh

```php
public function test_submit_application_changes_status(): void
{
    $application = Application::factory()->create(['status' => ApplicationStatus::Draft]);

    app(SubmitApplicationAction::class)->execute($application);

    $this->assertEquals(ApplicationStatus::Submitted, $application->fresh()->status);
}
```

Jalankan: `php artisan test` atau `composer test`.

---

## 15. Code Quality

- **Laravel Pint:** `./vendor/bin/pint` sebelum commit
- **Strict models:** Eloquent strict mode aktif di non-production
- **Type hints:** Parameter dan return type wajib di class aplikasi
- **Final classes:** Service, Action, DTO, Repository — prefer `final`
- **No `@` suppression:** Handle exception explicitly

---

## 16. Git & Commit (rekomendasi)

Format commit message:

```
feat(applications): add submit workflow action
fix(letters): correct letter number sequence reset
docs: update database blueprint
```

Prefix: `feat`, `fix`, `refactor`, `test`, `docs`, `chore`.

---

## Checklist PR Modul Baru

- [ ] Tidak ada query Eloquent di Livewire/Blade
- [ ] FormRequest dengan pesan Indonesia
- [ ] Service/Action + Repository + DTO
- [ ] Policy registered (jika CRUD)
- [ ] Event + Listener/Notification untuk aksi penting
- [ ] UI memakai komponen design system
- [ ] Test minimal happy path Action/Service
- [ ] Migration sesuai blueprint (bukan ad-hoc)
