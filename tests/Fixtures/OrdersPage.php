<?php

declare(strict_types=1);

namespace Atendwa\ActionWatch\Tests\Fixtures;

use Atendwa\ActionWatch\Facades\ActionWatch;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Pages\Page;
use Illuminate\Validation\ValidationException;
use Override;
use RuntimeException;

final class OrdersPage extends Page
{
    /**
     * @throws ValidationException
     */
    public function refuse(): never
    {
        throw ValidationException::withMessages(['total' => 'Too low.']);
    }

    public function explode(): never
    {
        throw new RuntimeException('The method broke.');
    }

    public function reload(): void
    {
        User::query()->count();
    }

    #[Override]
    protected function getHeaderActions(): array
    {
        return [
            Action::make('approve')->action(function (): void {
                User::query()->count();
                User::query()->count();
            }),
            Action::make('nested')->action(fn (): mixed => ActionWatch::measure('inner', fn (): int => User::query()->count())),
            Action::make('rename')->schema([TextInput::make('name')->required()])->action(fn (): int => User::query()->count()),
            Action::make('explode')->action(fn (): never => throw new RuntimeException('The action broke.')),
            Action::make('refuse')->action(fn (): never => $this->refuse()),
            Action::make('halt')->action(fn (Action $action) => $action->halt()),
            Action::make('fail')->action(fn (Action $action) => $action->failure()),
        ];
    }
}
