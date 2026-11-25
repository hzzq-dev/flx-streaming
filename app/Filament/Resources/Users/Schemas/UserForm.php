<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Http\Controllers\AuthController;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        $genders = array_combine(AuthController::GENDERS, AuthController::GENDERS);
        $orientations = array_combine(AuthController::SEXUAL_ORIENTATIONS, AuthController::SEXUAL_ORIENTATIONS);
        

        return $schema
            ->components([
                Section::make('Dados Pessoais')
                    ->columns(2)
                    ->schema([
                        TextInput::make('first_name')
                            ->label('Nome')
                            ->required()
                            ->maxLength(100),

                        TextInput::make('last_name')
                            ->label('Sobrenome')
                            ->required()
                            ->maxLength(100),

                        DatePicker::make('birth_date')
                            ->label('Data de nascimento')
                            ->displayFormat('d/m/Y')
                            ->maxDate(now()),

                        TextInput::make('cpf')
                            ->label('CPF (apenas números)')
                            ->maxLength(14)
                            ->dehydrateStateUsing(fn (?string $state): ?string => $state ? preg_replace('/\D/', '', $state) : null)
                            ->unique(ignoreRecord: true),

                        TextInput::make('email')
                            ->label('E-mail')
                            ->email()
                            ->required()
                            ->unique(ignoreRecord: true),

                        TextInput::make('phone')
                            ->label('Telefone')
                            ->tel()
                            ->maxLength(30),
                    ])
                    ->columnSpanFull(),

                Section::make('Localização')
                    ->columns(3)
                    ->schema([
                        TextInput::make('country')
                            ->label('País')
                            ->default('Brasil')
                            ->maxLength(100),

                        Select::make('state')
                            ->label('Estado (UF)')
                            ->searchable()
                            ->options([
                                'AC' => 'Acre', 'AL' => 'Alagoas', 'AP' => 'Amapá', 'AM' => 'Amazonas',
                                'BA' => 'Bahia', 'CE' => 'Ceará', 'DF' => 'Distrito Federal', 'ES' => 'Espírito Santo',
                                'GO' => 'Goiás', 'MA' => 'Maranhão', 'MT' => 'Mato Grosso', 'MS' => 'Mato Grosso do Sul',
                                'MG' => 'Minas Gerais', 'PA' => 'Pará', 'PB' => 'Paraíba', 'PR' => 'Paraná',
                                'PE' => 'Pernambuco', 'PI' => 'Piauí', 'RJ' => 'Rio de Janeiro', 'RN' => 'Rio Grande do Norte',
                                'RS' => 'Rio Grande do Sul', 'RO' => 'Rondônia', 'RR' => 'Roraima', 'SC' => 'Santa Catarina',
                                'SP' => 'São Paulo', 'SE' => 'Sergipe', 'TO' => 'Tocantins',
                            ]),

                        TextInput::make('city')
                            ->label('Cidade')
                            ->maxLength(150),

                        TextInput::make('address')
                            ->label('Endereço (Opcional)')
                            ->maxLength(255)
                            ->columnSpanFull(),
                    ])
                    ->columnSpanFull(),

                Section::make('Perfil Demográfico')
                    ->columns(2)
                    ->schema([
                        Select::make('gender')
                            ->label('Gênero')
                            ->options($genders),

                        Select::make('sexual_orientation')
                            ->label('Orientação sexual')
                            ->options($orientations),
                    ])
                    ->columnSpanFull(),

                Section::make('Acesso e Permissões')
                    ->columns(2)
                    ->schema([
                        TextInput::make('password')
                            ->label('Senha')
                            ->password()
                            ->revealable()
                            ->required(fn (string $operation): bool => $operation === 'create')
                            ->dehydrated(fn (?string $state): bool => filled($state))
                            ->helperText('Na edição, deixe em branco para manter a senha atual.'),

                        Toggle::make('is_admin')
                            ->label('Acesso ao Painel Admin')
                            ->helperText('Atenção: ative apenas para administradores da plataforma.')
                            ->default(false),
                    ])
                    ->columnSpanFull(),
            
            \Filament\Forms\Components\Toggle::make('is_vip')
    ->label('Assinante VIP (Sem Anúncios)')
    ->default(false),

\Filament\Forms\Components\DateTimePicker::make('vip_until')
    ->label('VIP válido até (opcional)')
    ->helperText('Deixe vazio para acesso VIP vitalício.'),
            
            ]);
    }
}