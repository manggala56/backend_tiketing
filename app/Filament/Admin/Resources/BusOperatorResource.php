<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\BusOperatorResource\Pages;
use App\Models\BusOperator;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class BusOperatorResource extends Resource
{
    protected static ?string $model = BusOperator::class;

    protected static ?string $navigationIcon = 'heroicon-o-truck';

    protected static ?string $navigationGroup = 'Mitra & Keuangan';

    protected static ?string $navigationLabel = 'Mitra PO Bus';

    protected static ?int $navigationSort = 1;

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->isSuperAdmin();
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Profil PO Bus')->columns(2)->schema([
                Forms\Components\TextInput::make('code')
                    ->label('Kode PO')
                    ->required()
                    ->maxLength(32)
                    ->unique(ignoreRecord: true),
                Forms\Components\TextInput::make('name')
                    ->label('Nama PO')
                    ->required()
                    ->maxLength(255),
                Forms\Components\TextInput::make('contact_name')
                    ->label('Nama PIC')
                    ->maxLength(255),
                Forms\Components\TextInput::make('contact_phone')
                    ->label('Nomor Telepon PIC')
                    ->maxLength(32),
            ]),
            Forms\Components\Section::make('Komisi & Rekening Pencairan')->columns(2)->schema([
                Forms\Components\Select::make('commission_type')
                    ->label('Tipe Komisi')
                    ->options([
                        'percentage' => 'Persentase (%)',
                        'flat' => 'Flat Fee (IDR)',
                    ])
                    ->default('percentage')
                    ->required(),
                Forms\Components\TextInput::make('commission_value')
                    ->label('Nilai Komisi')
                    ->numeric()
                    ->minValue(0)
                    ->required(),
                Forms\Components\TextInput::make('bank_name')
                    ->label('Nama Bank')
                    ->required()
                    ->maxLength(255),
                Forms\Components\TextInput::make('bank_account_number')
                    ->label('Nomor Rekening')
                    ->required()
                    ->maxLength(255),
                Forms\Components\TextInput::make('bank_account_name')
                    ->label('Nama Pemilik Rekening')
                    ->maxLength(255),
                Forms\Components\Toggle::make('is_active')
                    ->label('Aktif')
                    ->default(true),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('code')->label('Kode')->badge()->searchable(),
                Tables\Columns\TextColumn::make('name')->label('Nama PO')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('commission_type')
                    ->label('Komisi')
                    ->formatStateUsing(fn (BusOperator $record): string => $record->commission_type === 'percentage'
                        ? "{$record->commission_value}%"
                        : 'Rp '.number_format((float) $record->commission_value, 0, ',', '.')),
                Tables\Columns\TextColumn::make('bank_name')->label('Bank'),
                Tables\Columns\TextColumn::make('bank_account_number')->label('No. Rekening'),
                Tables\Columns\IconColumn::make('is_active')->label('Aktif')->boolean(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListBusOperators::route('/'),
            'create' => Pages\CreateBusOperator::route('/create'),
            'edit' => Pages\EditBusOperator::route('/{record}/edit'),
        ];
    }
}
