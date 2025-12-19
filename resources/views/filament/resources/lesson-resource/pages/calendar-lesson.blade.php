<x-filament-panels::page>
    <div class="space-y-6">
        <div class="mb-6">
            @livewire(\App\Filament\Resources\LessonResource\Widgets\LessonsTodayWidget::class)
        </div>

        <div>
            @livewire(\App\Filament\Resources\LessonResource\Widgets\LessonCalendarWidget::class)
        </div>
    </div>
</x-filament-panels::page>

