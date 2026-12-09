<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SaleResource\Pages;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Customer;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Actions\Action;

class SaleResource extends Resource
{
    protected static ?string $model = Sale::class;

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';
    protected static ?string $navigationGroup = 'POS';
    public static function form(Form $form): Form
    {
        return $form
            ->schema([

            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                IconColumn::make('print')
                ->label('Printed')
                ->boolean()
                ->trueIcon('heroicon-o-check-circle')   // ✅ tick icon
                ->trueColor('success')
                ->falseColor('danger'),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Created At')
                    ->dateTime('d M h:i A')
                    ->sortable(),
                Tables\Columns\TextColumn::make('contact_name')
                    ->label('Contact Name')
                    ->getStateUsing(function ($record) {
                        return $record->contact_name ?: ($record->customer?->name ?? '—');
                    })
                    ->searchable(),
                Tables\Columns\TextColumn::make('contact_number')
                    ->label('Contact Number')
                    ->getStateUsing(function ($record) {
                        $contact = $record->contact_number;
                        $customerPhone = $record->customer?->phone;
                        return $contact && $customerPhone && $contact !== $customerPhone
                            ? "{$contact} ({$customerPhone})"
                            : ($contact ?: ($customerPhone ?? '—'));
                    })
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('address')
                    ->label('Address')
                    ->getStateUsing(function ($record) {
                        $saleAddress = $record->address;
                        $customerAddress = $record->customer?->address;

                        return $saleAddress && $customerAddress && $saleAddress !== $customerAddress
                            ? "{$saleAddress} ({$customerAddress})"
                            : ($saleAddress ?: ($customerAddress ?? '—'));
                    })
                    ->searchable()
                    ->sortable(),
                
                Tables\Columns\TextColumn::make('paid')
                    ->label('Amount Paid')
                    ->money('usd', true)
                    ->description(fn (Sale $record): ?string => $record->cod ? '៛' . number_format(round(($record->paid ?? 0) * $record->exchange_rate)) : null)
                    ->sortable(),
                Tables\Columns\TextColumn::make('note')
                    ->label('Note')
                    ->searchable()
                    ->sortable(),
                IconColumn::make('cod')
                    ->label('COD')
                    ->boolean()
                    ->trueIcon('heroicon-o-check-circle')   // ✅ tick icon
                    ->trueColor('success')
                    ->falseColor('negative')
                    ->sortable(),
               

            ])
            ->filters([
            Filter::make('created_at_range')
            ->label('Created Between')
            ->form([
                Forms\Components\DatePicker::make('from')->label('From'),
                Forms\Components\DatePicker::make('until')->label('Until'),
            ])
            ->query(function ($query, array $data) {
                return $query
                    ->when($data['from'], fn ($q, $date) => $q->whereDate('created_at', '>=', $date))
                    ->when($data['until'], fn ($q, $date) => $q->whereDate('created_at', '<=', $date));
            }),
            SelectFilter::make('customer_type')
            ->label('Customer Type')
            ->options([
                'regular' => 'Regular',
                'member' => 'Member',
                'walkin' => 'Walk-in',
                'guest' => 'Guest (Online)',
            ]),
            SelectFilter::make('note')
            ->label('Note')
            ->options([
                'pending' => 'Pending',
                'success' => 'Success',
                'return' => 'Return',
            ]),
            Filter::make('cod')
            ->label('Cash on Delivery (COD)')
            ->query(fn (Builder $query): Builder => $query->where('cod', true)),
            
            ])

        ->actions([
            Tables\Actions\ViewAction::make()
                ->label('')
                ->icon('heroicon-o-printer')
                ->button()
                ->color(fn (Sale $record) => $record->customer_type === 'guest' ? 'danger' : 'gray')
                ->disabled(fn (Sale $record): bool => ! $record->hasContactAndAddress())
                ->tooltip(fn (Sale $record): ?string => ! $record->hasContactAndAddress()
                    ? 'Address and contact number are required to print'
                    : null),
            Tables\Actions\Action::make('cod_note')
                ->label('Note')
                ->visible(fn (Sale $record): bool => (bool) $record->cod)
                ->form([
                    Forms\Components\Select::make('note')
                        ->label('Note')
                        ->options([
                            'pending' => 'Pending',
                            'success' => 'Success',
                            'return' => 'Return',
                        ])
                        ->required(),
                ])
                ->modalHeading('Update Note')
                ->modalButton('Save')
                ->action(function (Sale $record, array $data) {
                    $record->update([
                        'note' => $data['note'] ?? null,
                    ]);
                }),
            Tables\Actions\Action::make('edit')
                ->label('')
                ->icon('heroicon-o-pencil')
                ->url(fn (Sale $record) => '/admin/create-sale-transaction?sale_id=' . $record->id)
                ->openUrlInNewTab(),
            Tables\Actions\DeleteAction::make()
                ->label(''),
        ])
                ->bulkActions([
                    //     Tables\Actions\BulkActionGroup::make([
                    //     Tables\Actions\DeleteBulkAction::make(),
                    // ]),
                ]);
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
            'index' => Pages\ListSales::route('/'),
            'view' => Pages\ViewSale::route('/{record}'),
        ];
    }

    public static function getCreateButtonUrl(): string
    {
        return '/admin/create-sale-transaction';
    }

}
