<x-filament-panels::page>
    <div style="display: flex; flex-direction: column; gap: 1.5rem;">
        <x-filament::section
            heading="Novo disparo"
            description="Envie avisos de estreias, lives ou comunicados escolhendo os canais abaixo."
        >
            <form wire:submit="dispatchNotification" style="display: flex; flex-direction: column; gap: 1.25rem;">
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 1rem;">
                    <div>
                        <label style="display: block; font-size: 0.875rem; font-weight: 500; margin-bottom: 0.4rem;">
                            Título <span style="color: #dc2626;">*</span>
                        </label>
                        <x-filament::input.wrapper>
                            <x-filament::input
                                type="text"
                                wire:model="titleInput"
                                placeholder="Ex: Live no ar agora!"
                                required
                            />
                        </x-filament::input.wrapper>
                        @error('titleInput')
                            <p style="font-size: 0.75rem; color: #dc2626; margin-top: 0.25rem;">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label style="display: block; font-size: 0.875rem; font-weight: 500; margin-bottom: 0.4rem;">
                            Link de destino (opcional)
                        </label>
                        <x-filament::input.wrapper>
                            <x-filament::input
                                type="url"
                                wire:model="urlInput"
                                placeholder="https://flx.xyz.br/assistir/..."
                            />
                        </x-filament::input.wrapper>
                        @error('urlInput')
                            <p style="font-size: 0.75rem; color: #dc2626; margin-top: 0.25rem;">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div>
                    <label style="display: block; font-size: 0.875rem; font-weight: 500; margin-bottom: 0.4rem;">
                        Mensagem <span style="color: #dc2626;">*</span>
                    </label>
                    <x-filament::input.wrapper>
                        <textarea
                            rows="3"
                            wire:model="bodyInput"
                            placeholder="Escreva o aviso para a audiência..."
                            required
                            class="fi-input block w-full border-none bg-transparent py-1.5 px-3 text-base text-gray-950 outline-none placeholder:text-gray-400 focus:ring-0 sm:text-sm dark:text-white dark:placeholder:text-gray-500"
                            style="width: 100%; padding: 0.5rem 0.75rem; resize: vertical;"
                        ></textarea>
                    </x-filament::input.wrapper>
                    @error('bodyInput')
                        <p style="font-size: 0.75rem; color: #dc2626; margin-top: 0.25rem;">{{ $message }}</p>
                    @enderror
                </div>

                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 1rem; align-items: start;">
                    <div>
                        <label style="display: block; font-size: 0.875rem; font-weight: 500; margin-bottom: 0.6rem;">
                            Canais de envio
                        </label>
                        <div style="display: flex; flex-wrap: wrap; gap: 1rem;">
                            <label style="display: inline-flex; align-items: center; gap: 0.5rem; font-size: 0.875rem; cursor: pointer;">
                                <x-filament::input.checkbox wire:model="sendLocal" />
                                <span>Sininho no site (Local)</span>
                            </label>

                            <label style="display: inline-flex; align-items: center; gap: 0.5rem; font-size: 0.875rem; cursor: pointer; {{ ! $this->oneSignalReady ? 'opacity: 0.6;' : '' }}">
                                <x-filament::input.checkbox wire:model="sendOneSignal" :disabled="! $this->oneSignalReady" />
                                <span>
                                    Push (OneSignal)
                                    @if(! $this->oneSignalReady)
                                        <span style="font-size: 0.75rem; opacity: 0.75;">(não configurado)</span>
                                    @endif
                                </span>
                            </label>

                            <label style="display: inline-flex; align-items: center; gap: 0.5rem; font-size: 0.875rem; cursor: pointer;">
                                <x-filament::input.checkbox wire:model="sendEmail" />
                                <span>E-mail (SMTP)</span>
                            </label>
                        </div>
                    </div>

                    <div>
                        <label style="display: block; font-size: 0.875rem; font-weight: 500; margin-bottom: 0.4rem;">
                            Público (Sininho, Push e E-mail)
                        </label>
                        <x-filament::input.wrapper>
                            <x-filament::input.select wire:model="audience">
                                <option value="all">Todos os usuários cadastrados</option>
                                <option value="verified">Apenas e-mails verificados</option>
                                <option value="admins">Apenas administradores (teste)</option>
                            </x-filament::input.select>
                        </x-filament::input.wrapper>
                    </div>
                </div>

                <div style="padding-top: 0.25rem;">
                    <x-filament::button type="submit" icon="heroicon-o-paper-airplane" wire:loading.attr="disabled">
                        <span wire:loading.remove>Disparar notificação</span>
                        <span wire:loading>Enviando...</span>
                    </x-filament::button>
                </div>
            </form>
        </x-filament::section>

        <x-filament::section heading="Histórico recente">
            @if($this->campaigns->isEmpty())
                <p style="font-size: 0.875rem; opacity: 0.7;">Nenhuma notificação disparada ainda.</p>
            @else
                <div style="overflow-x: auto;">
                    <table style="width: 100%; text-align: left; font-size: 0.875rem; border-collapse: collapse;">
                        <thead>
                            <tr style="border-bottom: 1px solid rgba(128,128,128,0.2); font-size: 0.75rem; text-transform: uppercase; opacity: 0.7;">
                                <th style="padding: 0.6rem 1rem 0.6rem 0;">Data</th>
                                <th style="padding: 0.6rem 1rem 0.6rem 0;">Título</th>
                                <th style="padding: 0.6rem 1rem 0.6rem 0;">Canais / Resultado</th>
                                <th style="padding: 0.6rem 0;">Autor</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($this->campaigns as $c)
                                <tr style="border-bottom: 1px solid rgba(128,128,128,0.12);">
                                    <td style="padding: 0.75rem 1rem 0.75rem 0; white-space: nowrap; opacity: 0.75;">
                                        {{ $c->created_at->format('d/m/Y H:i') }}
                                    </td>
                                    <td style="padding: 0.75rem 1rem 0.75rem 0;">
                                        <div style="font-weight: 600;">{{ $c->title }}</div>
                                        <div style="font-size: 0.75rem; opacity: 0.75; margin-top: 0.15rem;">{{ \Illuminate\Support\Str::limit($c->body, 90) }}</div>
                                    </td>
                                    <td style="padding: 0.75rem 1rem 0.75rem 0; font-size: 0.75rem; line-height: 1.5;">
                                        @if($c->send_local) <div>• Sininho: <strong>{{ $c->local_count }}</strong></div> @endif
                                        @if($c->send_onesignal) <div>• OneSignal: <strong>{{ $c->onesignal_status }}</strong></div> @endif
                                        @if($c->send_email) <div>• E-mail: <strong>{{ $c->email_count }}</strong></div> @endif
                                    </td>
                                    <td style="padding: 0.75rem 0; opacity: 0.75;">
                                        {{ $c->author?->name ?? 'Sistema' }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-filament::section>
    </div>
</x-filament-panels::page>
