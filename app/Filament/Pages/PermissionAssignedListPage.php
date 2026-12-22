<?php
namespace App\Filament\Pages;
use App\Filament\Support\BaseFormPage;
use App\Models\User;
use App\Modules\Platform\Models\Role;
use Filament\Forms\Components\Placeholder;
use Filament\Schemas\Schema;
class PermissionAssignedListPage extends BaseFormPage {
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-shield-check';
    protected static string|\UnitEnum|null $navigationGroup = 'Roles & Permissions';
    protected static ?int $navigationSort = 2;
    protected static ?string $navigationLabel = 'Permission Assigned List';
    protected static ?string $title = 'Permission Assigned List';
    protected static ?string $slug = 'permission-assigned-list';
    public string $submitLabel = 'Refresh';
    public function form(Schema $schema): Schema { return $schema->statePath('data')->components([
        Placeholder::make('note')->label('Who has which role and permissions')
            ->content('Assign roles and permissions from the Roles menu; this list shows the current assignment.'),
    ]); }
    public function submit(): void { $this->ok('Permission assignment list refreshed.'); }
    public function tableData(): ?array {
        $roles = Role::withoutGlobalScopes()
            ->when($this->instituteId(), fn ($q) => $q->where(fn ($w) => $w->where('institute_id', $this->instituteId())->orWhereNull('institute_id')))
            ->with('permissions')->orderBy('name')->get();
        $usersByRole = User::query()->with('roles')->get()
            ->flatMap(fn ($u) => $u->roles->map(fn ($r) => [$r->id => $u->name]))
            ->reduce(function ($carry, $item) {
                foreach ($item as $roleId => $name) $carry[$roleId][] = $name;
                return $carry;
            }, []);
        $rows = $roles->map(fn ($r) => [
            $r->name,
            implode(', ', $usersByRole[$r->id] ?? []) ?: '-',
            (string) $r->permissions->count(),
            $r->permissions->pluck('name')->implode(', ') ?: '-',
        ])->all();
        return ['headers'=>['Role','Assigned Users','Permissions','Permission List'],'rows'=>$rows];
    }
}
