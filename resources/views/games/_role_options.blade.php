{{-- Option commune à la création et à la modification d'une partie : $game peut être absent. --}}
<label class="option">
    <input type="checkbox" name="reveal_dead_roles" value="1" class="check"
           @checked(old('_token') ? old('reveal_dead_roles') : ($game->reveal_dead_roles ?? false))>
    <span>
        <span class="flex items-center gap-1.5 text-sm font-semibold"><x-icon name="eye" class="size-4 text-lamp" />Révéler le rôle des morts</span>
        <span class="block text-xs leading-snug text-label">Décoché : les rôles restent cachés jusqu'à la fin de la partie, même ceux des joueurs éliminés.</span>
    </span>
</label>
