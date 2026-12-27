<?php

declare(strict_types=1);

namespace Atendwa\ActionWatch\Filament\Pages;

use Atendwa\ActionWatch\Filament\Concerns\HasActionWatchNavigation;
use Atendwa\ActionWatch\Models\ActionWatchRun;
use Atendwa\ActionWatch\Queries\ActionTotalsQuery;
use Atendwa\ActionWatch\Support\Limits;
use Atendwa\ActionWatch\Support\Megabytes;
use Filament\Actions\Action;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\RepeatableEntry\TableColumn;
use Filament\Infolists\Components\TextEntry;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Width;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Gate;
use Override;

final class ActionWatchPage extends Page implements HasTable
{
    use HasActionWatchNavigation;
    use InteractsWithTable;

    private const int DEFAULT_HOURS = 24;

    private const int LATEST_RUNS = 25;

    protected static ?string $title = 'Action watch';

    #[Override]
    public function getMaxContentWidth(): Width
    {
        return Width::Full;
    }

    #[Override]
    public static function canAccess(): bool
    {
        return Gate::allows('viewActionWatch');
    }

    #[Override]
    public function content(Schema $schema): Schema
    {
        return $schema->components([EmbeddedTable::make()]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->query($this->totals(...))
            ->defaultSort('longest_duration', 'desc')
            ->emptyStateHeading('Nothing was measured in this period')
            ->recordActions([$this->runsAction()])
            ->recordAction('runs')
            ->filters([$this->periodFilter()])
            ->columns([
                TextColumn::make('name')->label('Action')->searchable()->sortable()->wrap(),
                TextColumn::make('runs')->numeric()->sortable(),
                TextColumn::make('average_duration')->label('Average')->numeric(decimalPlaces: 0)->suffix(' ms')->sortable(),
                TextColumn::make('longest_duration')->label('Slowest')->numeric()->suffix(' ms')->sortable()->badge()
                    ->color(fn (int|string $state, ActionWatchRun $record): string => $this->colour((int) $state > Limits::for($record->name)->duration)),
                TextColumn::make('most_queries')->label('Most queries')->wrapHeader()->numeric()->sortable()->badge()
                    ->color(fn (int|string $state, ActionWatchRun $record): string => $this->colour((int) $state > Limits::for($record->name)->queries)),
                TextColumn::make('most_memory')->label('Most memory')->wrapHeader()->formatStateUsing(fn (mixed $state): string => Megabytes::format($state))->sortable(),
                TextColumn::make('runs_over_limit')->label('Over limit')->wrapHeader()->numeric()->sortable(),
                TextColumn::make('failed_runs')->label('Failed')->numeric()->sortable(),
                TextColumn::make('created_at')->label('Last run')->since()->sortable()->toggleable(isToggledHiddenByDefault: true),
            ]);
    }

    protected function resolveTableRecord(?string $key): ?ActionWatchRun
    {
        $run = ActionWatchRun::query()->find((int) $key);

        return $run instanceof ActionWatchRun ? $this->totals()->where('name', $run->name)->first() : null;
    }

    /**
     * @return Builder<ActionWatchRun>
     */
    private function totals(): Builder
    {
        return ActionTotalsQuery::since(now()->subHours($this->hours()));
    }

    private function runsAction(): Action
    {
        return Action::make('runs')
            ->modalHeading(fn (ActionWatchRun $record): string => $record->name)
            ->modalDescription('The latest ' . self::LATEST_RUNS . ' runs')
            ->modalCancelActionLabel('Close')
            ->icon('heroicon-o-list-bullet')
            ->modalSubmitAction(false)
            ->label('Show the runs')
            ->iconButton()
            ->slideOver()
            ->schema([
                RepeatableEntry::make('latest')
                    ->hiddenLabel()
                    ->state(fn (ActionWatchRun $record): Collection => $this->latestRuns($record->name))
                    ->table(array_map(TableColumn::make(...), ['When', 'Who', 'Time', 'Queries', 'Memory', 'Result']))
                    ->schema([
                        TextEntry::make('created_at')->dateTime(),
                        TextEntry::make('user.' . config()->string('action-watch.user.title_attribute'))->placeholder('Nobody'),
                        TextEntry::make('duration')->numeric()->suffix(' ms'),
                        TextEntry::make('queries')->numeric(),
                        TextEntry::make('memory')->formatStateUsing(fn (mixed $state): string => Megabytes::format($state)),
                        TextEntry::make('is_failed')->badge()
                            ->formatStateUsing(fn (bool $state): string => $state ? 'Failed' : 'Done')
                            ->color(fn (bool $state): string => $state ? 'danger' : 'success'),
                    ]),
            ]);
    }

    private function periodFilter(): SelectFilter
    {
        return SelectFilter::make('period')
            ->options([1 => 'Last hour', 24 => 'Last 24 hours', 168 => 'Last 7 days', 720 => 'Last 30 days'])
            ->query(fn (Builder $query): Builder => $query)
            ->selectablePlaceholder(false)
            ->default(self::DEFAULT_HOURS);
    }

    /**
     * @return Collection<int, ActionWatchRun>
     */
    private function latestRuns(string $name): Collection
    {
        return ActionWatchRun::query()->with('user')->where('name', $name)->latest('id')->limit(self::LATEST_RUNS)->get();
    }

    private function hours(): int
    {
        $hours = $this->getTableFilterState('period')['value'] ?? null;

        return is_numeric($hours) ? max(1, (int) $hours) : self::DEFAULT_HOURS;
    }

    private function colour(bool $isOverLimit): string
    {
        return $isOverLimit ? 'warning' : 'gray';
    }
}
