<?php

namespace App\Filament\Resources;

use App\Filament\Resources\LessonResource\Pages;
use App\Filament\Resources\LessonResource\Widgets\LessonsTodayWidget;
use App\Models\Lesson;
use App\Models\User;
use App\Models\Vehicle;
use App\Rules\NoLessonConflict;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class LessonResource extends Resource
{
    protected static ?string $model = Lesson::class;

    protected static ?string $navigationIcon = 'heroicon-o-calendar-days';

    protected static ?string $navigationGroup = 'Scheduling';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Lesson Details')
                    ->schema([
                        Forms\Components\Select::make('student_id')
                            ->label('Student')
                            ->relationship('student', 'name', fn (Builder $query) => $query->where('role', 'student'))
                            ->required()
                            ->searchable()
                            ->preload()
                            ->reactive()
                            ->afterStateUpdated(fn ($state, Forms\Set $set) => $set('vehicle_id', null))
                            ->columnSpan(1),

                        Forms\Components\Select::make('instructor_id')
                            ->label('Instructor')
                            ->relationship('instructor', 'name', fn (Builder $query) => $query->where('role', 'instructor'))
                            ->required()
                            ->searchable()
                            ->preload()
                            ->reactive()
                            ->columnSpan(1),

                        Forms\Components\Select::make('vehicle_id')
                            ->label('Vehicle')
                            ->options(function (Forms\Get $get) {
                                $studentId = $get('student_id');
                                
                                $query = Vehicle::active();
                                
                                if ($studentId) {
                                    $student = User::find($studentId);
                                    if ($student && $student->preferred_transmission) {
                                        $query->transmission($student->preferred_transmission);
                                    }
                                }

                                return $query->get()->mapWithKeys(function ($vehicle) {
                                    return [$vehicle->id => $vehicle->full_name];
                                });
                            })
                            ->required()
                            ->searchable()
                            ->preload()
                            ->disabled(fn (Forms\Get $get) => !$get('student_id'))
                            ->helperText(fn (Forms\Get $get) => 
                                $get('student_id') 
                                    ? 'Showing vehicles matching student\'s transmission preference'
                                    : 'Please select a student first'
                            )
                            ->columnSpan(1),

                        Forms\Components\Select::make('status')
                            ->options([
                                'pending' => 'Pending',
                                'confirmed' => 'Confirmed',
                                'completed' => 'Completed',
                                'no_show' => 'No Show',
                            ])
                            ->default('pending')
                            ->required()
                            ->columnSpan(1),

                        Forms\Components\DateTimePicker::make('start_time')
                            ->required()
                            ->native(false)
                            ->reactive()
                            ->columnSpan(1),

                        Forms\Components\DateTimePicker::make('end_time')
                            ->required()
                            ->native(false)
                            ->reactive()
                            ->after('start_time')
                            ->columnSpan(1),

                        Forms\Components\Textarea::make('notes')
                            ->rows(3)
                            ->columnSpanFull(),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('student.name')
                    ->label('Student')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('instructor.name')
                    ->label('Instructor')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('vehicle.full_name')
                    ->label('Vehicle')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('start_time')
                    ->dateTime('M j, Y g:i A')
                    ->sortable(),

                Tables\Columns\TextColumn::make('end_time')
                    ->dateTime('M j, Y g:i A')
                    ->sortable(),

                Tables\Columns\BadgeColumn::make('status')
                    ->colors([
                        'warning' => 'pending',
                        'success' => 'confirmed',
                        'info' => 'completed',
                        'danger' => 'no_show',
                    ])
                    ->formatStateUsing(fn (string $state): string => ucfirst(str_replace('_', ' ', $state))),

                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'pending' => 'Pending',
                        'confirmed' => 'Confirmed',
                        'completed' => 'Completed',
                        'no_show' => 'No Show',
                    ]),

                Tables\Filters\SelectFilter::make('student_id')
                    ->label('Student')
                    ->relationship('student', 'name', fn (Builder $query) => $query->where('role', 'student'))
                    ->searchable()
                    ->preload(),

                Tables\Filters\SelectFilter::make('instructor_id')
                    ->label('Instructor')
                    ->relationship('instructor', 'name', fn (Builder $query) => $query->where('role', 'instructor'))
                    ->searchable()
                    ->preload(),

                Tables\Filters\Filter::make('start_time')
                    ->form([
                        Forms\Components\DatePicker::make('start_from')
                            ->label('Start From'),
                        Forms\Components\DatePicker::make('start_until')
                            ->label('Start Until'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['start_from'],
                                fn (Builder $query, $date): Builder => $query->whereDate('start_time', '>=', $date),
                            )
                            ->when(
                                $data['start_until'],
                                fn (Builder $query, $date): Builder => $query->whereDate('start_time', '<=', $date),
                            );
                    }),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('start_time', 'desc');
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListLessons::route('/'),
            'create' => Pages\CreateLesson::route('/create'),
            'edit' => Pages\EditLesson::route('/{record}/edit'),
            'calendar' => Pages\CalendarLesson::route('/calendar'),
        ];
    }

    public static function getWidgets(): array
    {
        return [
            LessonsTodayWidget::class,
        ];
    }

    public static function getNavigationBadge(): ?string
    {
        return static::getModel()::where('status', 'pending')->count() ?: null;
    }
}

