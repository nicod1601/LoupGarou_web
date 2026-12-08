{{--
    Choix du nombre de cartes de chaque rôle (création de partie et modification avant le lancement).
    Variables : $roles, $teams, $maxPlayers, $manualRoles, $counts (rôle => nombre), $disabledRoles, $comedianCards.
--}}
        <div>
            <div class="sticky top-[3.4rem] z-20 -mx-4 mb-3 flex items-center justify-between gap-3 border-b border-contour/60 bg-sheet/95 px-4 py-2.5 backdrop-blur sm:static sm:mx-0 sm:border-0 sm:bg-transparent sm:p-0 sm:backdrop-blur-none">
                <span class="label mb-0">Rôles de la partie</span>
                <span data-role-box data-ok="false"
                      class="badge data-[ok=true]:border-ok/50 data-[ok=true]:text-ok data-[ok=false]:border-mark/60 data-[ok=false]:text-mark">
                    <span data-role-total>0</span> / <span data-role-max>0</span> attribués
                </span>
            </div>

            @foreach ($teams as $teamKey => $teamLabel)
                <h3 class="section-title mb-2 mt-7 first:mt-0">{{ $teamLabel }}</h3>
                <div class="grid gap-3 md:grid-cols-2">
                    @foreach ($roles as $key => $role)
                        @continue($role['team'] !== $teamKey)
                        @php $step = $role['step'] ?? 1; $cap = $role['max'] ?? $maxPlayers; $disabled = in_array($key, $disabledRoles, true); @endphp
                        <div class="role-row" data-role-row @if (in_array($key, $manualRoles, true)) data-manual @endif @if ($disabled) data-disabled="true" @endif data-active="{{ (int) old("roles.$key", $counts[$key] ?? 0) > 0 ? 'true' : 'false' }}">
                            <x-role-icon :role="$key" class="size-12 sm:size-14" />
                            <div class="min-w-0 flex-1">
                                <label for="role-{{ $key }}" class="block text-sm font-semibold">{{ $role['label'] }}</label>
                                <p class="text-xs leading-snug text-label">{{ $role['description'] }}</p>
                            </div>
                            <div class="stepper">
                                <button type="button" class="stepper-btn" @disabled($disabled) data-step="-{{ $step }}" aria-label="Retirer {{ $role['label'] }}"><x-icon name="minus" class="size-4" /></button>
                                <input id="role-{{ $key }}" name="roles[{{ $key }}]" type="number" inputmode="numeric" min="0" max="{{ $cap }}" step="{{ $step }}" data-role-count
                                       value="{{ old("roles.$key", $counts[$key] ?? 0) }}" class="stepper-input" @disabled($disabled)>
                                <button type="button" class="stepper-btn" @disabled($disabled) data-step="{{ $step }}" aria-label="Ajouter {{ $role['label'] }}"><x-icon name="plus" class="size-4" /></button>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endforeach
            <p class="hint">Le total des rôles doit être égal au nombre de places, avec au moins un loup-garou. Frères : 3 cartes, sœurs : 2 cartes.</p>
            @error('roles') <p class="error">{{ $message }}</p> @enderror
            @error('roles.*') <p class="error">{{ $message }}</p> @enderror
        </div>

        <fieldset>
            <legend class="label">Cartes du comédien</legend>
            <p class="hint !mt-0 mb-2">Si le comédien est dans la partie : choisis jusqu'à 3 rôles qu'il pourra jouer, une fois chacun. Les cartes non choisies sont tirées au sort parmi les rôles absents de la partie.</p>
            <div class="flex flex-wrap gap-2">
                @foreach (config('loupgarou.comedian_cards') as $card)
                    <label class="option">
                        <input type="checkbox" name="comedian_cards[]" value="{{ $card }}" class="check"
                               @checked(in_array($card, old('_token') ? old('comedian_cards', []) : ($comedianCards ?? []), true))>
                        <span class="text-sm font-semibold">{{ $roles[$card]['label'] }}</span>
                    </label>
                @endforeach
            </div>
            @error('comedian_cards') <p class="error">{{ $message }}</p> @enderror
        </fieldset>
