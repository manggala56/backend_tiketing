<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\UserResource\Pages;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Hash;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $navigationIcon = 'heroicon-o-users';

    protected static ?string $navigationGroup = 'Pengguna & Akses';

    protected static ?string $navigationLabel = 'Manajemen User';

    protected static ?int $navigationSort = 1;

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        $user = auth()->user();

        if ($user instanceof User && $user->isLocalAdmin()) {
            $query->where('role', User::ROLE_TECHNICIAN)
                ->where('airport_id', $user->airport_id);
        }

        return $query;
    }

    public static function form(Form $form): Form
    {
        $authUser = auth()->user();
        $isLocalAdmin = $authUser instanceof User && $authUser->isLocalAdmin();

        return $form->schema([
            Forms\Components\TextInput::make('name')
                ->label('Nama Lengkap')
                ->required()
                ->maxLength(255),
            Forms\Components\TextInput::make('email')
                ->label('Email')
                ->email()
                ->required()
                ->unique(ignoreRecord: true),
            Forms\Components\TextInput::make('password')
                ->label('Password')
                ->password()
                ->dehydrateStateUsing(fn (?string $state): ?string => filled($state) ? Hash::make($state) : null)
                ->dehydrated(fn (?string $state): bool => filled($state))
                ->required(fn (string $operation): bool => $operation === 'create'),
            Forms\Components\Select::make('role')
                ->label('Role')
                ->options($isLocalAdmin
                    ? [User::ROLE_TECHNICIAN => 'Teknisi Bandara']
                    : [
                        User::ROLE_SUPER_ADMIN => 'Super Admin (Pusat)',
                        User::ROLE_LOCAL_ADMIN => 'Admin Lokal (Bandara)',
                        User::ROLE_PO_ADMIN => 'Mitra PO',
                        User::ROLE_TECHNICIAN => 'Teknisi',
                    ])
                ->default($isLocalAdmin ? User::ROLE_TECHNICIAN : User::ROLE_LOCAL_ADMIN)
                ->disabled($isLocalAdmin)
                ->dehydrated()
                ->live()
                ->required(),
            Forms\Components\Select::make('airport_id')
                ->label('Bandara')
                ->relationship('airport', 'name')
                ->default(fn () => $isLocalAdmin ? $authUser->airport_id : null)
                ->disabled($isLocalAdmin)
                ->dehydrated()
                ->visible(fn (Get $get): bool => in_array($get('role'), [User::ROLE_LOCAL_ADMIN, User::ROLE_TECHNICIAN], true))
                ->required(fn (Get $get): bool => in_array($get('role'), [User::ROLE_LOCAL_ADMIN, User::ROLE_TECHNICIAN], true)),
            Forms\Components\Select::make('bus_operator_id')
                ->label('Mitra PO')
                ->relationship('busOperator', 'name')
                ->visible(fn (Get $get): bool => $get('role') === User::ROLE_PO_ADMIN)
                ->required(fn (Get $get): bool => $get('role') === User::ROLE_PO_ADMIN),
            Forms\Components\TextInput::make('employee_code')
                ->label('NIP / Kode Teknisi')
                ->maxLength(64)
                ->unique(ignoreRecord: true)
                ->visible(fn (Get $get): bool => $get('role') === User::ROLE_TECHNICIAN),
            Forms\Components\TextInput::make('pin')
                ->label('PIN Kiosk (6 Digit)')
                ->password()
                ->maxLength(32)
                ->dehydrated(false)
                ->visible(fn (Get $get): bool => $get('role') === User::ROLE_TECHNICIAN),
            Forms\Components\Toggle::make('is_active')
                ->label('Aktif')
                ->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')->label('Nama')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('email')->label('Email')->searchable(),
                Tables\Columns\TextColumn::make('role')->label('Role')->badge(),
                Tables\Columns\TextColumn::make('airport.code')->label('Bandara')->placeholder('-'),
                Tables\Columns\TextColumn::make('busOperator.code')->label('Mitra PO')->placeholder('-'),
                Tables\Columns\TextColumn::make('employee_code')->label('NIP')->placeholder('-'),
                Tables\Columns\IconColumn::make('is_active')->label('Aktif')->boolean(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListUsers::route('/'),
            'create' => Pages\CreateUser::route('/create'),
            'edit' => Pages\EditUser::route('/{record}/edit'),
        ];
    }
}
