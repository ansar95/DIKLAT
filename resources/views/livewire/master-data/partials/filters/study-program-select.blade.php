<x-ui.select name="filter_program" class="sm:w-64" wire:model.live="filterStudyProgramId">
    <option value="">Semua Program Studi</option>
    @foreach ($studyPrograms as $program)
        <option value="{{ $program->id }}">{{ $program->campus?->abbreviation ?? $program->campus?->name }} — {{ $program->name }}</option>
    @endforeach
</x-ui.select>
