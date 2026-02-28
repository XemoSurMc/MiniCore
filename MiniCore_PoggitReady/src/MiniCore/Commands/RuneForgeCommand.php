<?php

declare(strict_types=1);

namespace MiniCore\Commands;

use MiniCore\Main;
use MiniCore\Runes\RuneForgeMenu;
use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;

final class RuneForgeCommand extends Command{

    public function __construct(private Main $plugin){
        parent::__construct("runeforge", "Ouvrir le RuneForge", "/runeforge");
        $this->setPermission("minicore.runeforge");
    }

    public function execute(CommandSender $sender, string $label, array $args): bool{
        if(!$this->testPermission($sender)){
            return true;
        }

        if(!$sender instanceof Player){
            $sender->sendMessage("§cCommande en jeu uniquement.");
            return true;
        }

        (new RuneForgeMenu($this->plugin))->send($sender);
        return true;
    }
}
