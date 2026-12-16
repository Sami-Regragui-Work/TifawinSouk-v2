<?php

namespace App\Filament\Resources\Products;

use App\Filament\Resources\Products\Pages\CreateProduct;
use App\Filament\Resources\Products\Pages\EditProduct;
use App\Filament\Resources\Products\Pages\ListProducts;
use App\Filament\Resources\Products\Schemas\ProductForm;
use App\Filament\Resources\Products\Tables\ProductsTable;
use App\Models\Product;
use BackedEnum;
use Filament\Resources\Resource;
use App\Models\Category;
use Filament\Forms\Components\TextInput;
use Filament\Tables\Columns\TextColumn;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Tables\Filters\TrashedFilter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Facades\DB;

class ProductResource extends Resource
{
    protected static ?string $model = Product::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $recordTitleAttribute = 'Product';

    public static function form(Schema $schema): Schema
    {
        function getCategories(){
            $categories = DB::table('categories')->select('id', 'title')->get();
            return $categories->mapWithKeys(function ($category){
                return [$category->id => $category->title];
            })->toArray();
        }

        return $schema->schema([
            TextInput::make('name')->label('Product Name')->required()->maxLength(255),
            TextInput::make('reference')->label('Reference')->maxLength(255)
                ->unique(ignoreRecord: true)
                ->helperText('Leave empty to generate one automatically.'),
            TextInput::make('description')->label('Product Description')->required(),
            TextInput::make('price')->numeric()->minValue(0)->label('Product Price')->required(),
            TextInput::make('stock')->numeric()->minValue(0)->integer()->label('Stock Quantity')->required(),
            Select::make('categorie_id')->label('Product Categorie')->required()->options(getCategories()),
            FileUpload::make('image_path')->label('Product Image')->image()->disk('public')->directory('products'),
        ]);
    }


    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id'),
                TextColumn::make('reference')->searchable(),
                TextColumn::make('name')->searchable(),
                TextColumn::make('price')->money('MAD')->sortable(),
                TextColumn::make('stock')->sortable(),
            ])
            ->filters([TrashedFilter::make()])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
                RestoreAction::make(),
                ForceDeleteAction::make(),
            ]);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withoutGlobalScopes([SoftDeletingScope::class]);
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
            'index' => ListProducts::route('/'),
            'create' => CreateProduct::route('/create'),
            'edit' => EditProduct::route('/{record}/edit'),
        ];
    }
}
