{{--
    Tchat de la partie : un bouton flottant ouvre ou cache le panneau, un onglet par salon (village, loups, sœurs, frères, amoureux).
    Caché tant que le serveur ne l'ouvre pas (partie lancée, hors mode Table). Le comportement est dans resources/js/app.js.
--}}
<div class="chat" data-chat hidden data-url="{{ route('games.chat', $game) }}" data-post-url="{{ route('games.chat.store', $game) }}">
    <section id="chat-panel" class="chat-panel" data-chat-panel hidden aria-label="Tchat de la partie">
        <div class="chat-head">
            <div class="chat-tabs" data-chat-tabs role="tablist" aria-label="Salons du tchat"></div>
            <button type="button" class="btn btn-ghost !min-h-11 shrink-0 !rounded-none !px-3" data-chat-close title="Masquer le tchat" aria-label="Masquer le tchat">
                <x-icon name="cross" />
            </button>
        </div>
        <ol class="chat-log" data-chat-log role="log" aria-live="polite" aria-label="Messages"></ol>
        <p class="chat-lock" data-chat-lock hidden><x-icon name="lock" class="mt-0.5 size-4 shrink-0" /><span></span></p>
        <form class="chat-form" data-chat-form method="POST" action="{{ route('games.chat.store', $game) }}">
            @csrf
            <input type="hidden" name="channel" value="">
            <input class="input" type="text" name="body" maxlength="{{ config('loupgarou.chat.max_length') }}" autocomplete="off" enterkeyhint="send"
                   placeholder="Écrire un message…" aria-label="Ton message">
            <button class="btn btn-primary shrink-0" type="submit" title="Envoyer" aria-label="Envoyer"><x-icon name="send" /></button>
        </form>
        <p class="chat-error" data-chat-error role="alert" hidden></p>
    </section>

    <button type="button" class="btn chat-toggle" data-chat-toggle aria-expanded="false" aria-controls="chat-panel">
        <x-icon name="chat" />Tchat
        <span class="chat-count" data-chat-badge hidden>0</span>
    </button>
</div>
