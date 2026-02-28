<?php

declare(strict_types=1);

namespace MiniCore\Commands;

use MiniCore\Main;
use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\item\VanillaItems;
use pocketmine\player\Player;
use pocketmine\Server;

final class RuneCommand extends Command{

    public function __construct(private Main $plugin){
        parent::__construct("runes", "Donner des runes", "/runes give <player> <type> [level] [amount]");
        $this->setPermission("minicore.rune.give");
    }

    public function execute(CommandSender $sender, string $label, array $args): bool{
        if(!$this->testPermission($sender)){
            return true;
        }

        if(count($args) < 3 || strtolower($args[0]) !== "give"){
            $sender->sendMessage("§cUsage: /runes give <player> <type> [level] [amount]");
            $sender->sendMessage("§7Types: force, tank, speed, crit");
            return true;
        }

        $target = Server::getInstance()->getPlayerExact($args[1]);
        if(!$target instanceof Player){
            $sender->sendMessage("§cJoueur introuvable (doit être en ligne).");
            return true;
        }

        $type = strtolower($args[2]);
        $rules = (array)($this->plugin->getConfig()->getNested("runes.rules", []));
        if(!isset($rules[$type])){
            $sender->sendMessage("§cType invalide. Types: force, tank, speed, crit");
            return true;
        }

        $maxLevel = (int)($rules[$type]["max-level"] ?? 1);
        $level = (int)($args[3] ?? 1);
        $level = max(1, min($maxLevel, $level));

        $amount = (int)($args[4] ?? 1);
        $amount = max(1, min(64, $amount));

        $rune = VanillaItems::NETHER_STAR()->setCount($amount);
        $rune->setCustomName("§r§6Rune " . ucfirst($type) . " §7" . $this->roman($level));
        $rune->setLore([
            "§r§7RuneForge: /runeforge",
            "§r§7Place la rune + item",
            "§r§7et prends le résultat.",
            "",
            "§r§7Type: §f" . $type,
            "§r§7Niveau: §f" . $this->roman($level)
        ]);

        $tag = $rune->getNamedTag();
        $tag->setString("minicore_rune", "1");
        $tag->setString("rune_type", $type);
        $tag->setInt("rune_level", $level);
        $rune->setNamedTag($tag);

        $target->getInventory()->addItem($rune);
        $sender->sendMessage("§aRune donnée à §e{$target->getName()}§a.");
        return true;
    }

    private function roman(int $n): string{
        return match($n){
            1 => "I",
            2 => "II",
            3 => "III",
            4 => "IV",
            default => "V"
        };
    }
}
