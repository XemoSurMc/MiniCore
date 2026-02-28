<?php

declare(strict_types=1);

namespace MiniCore\Runes;

use MiniCore\Main;
use pocketmine\item\Item;

final class RuneUtils{

    public static function buildResult(Main $plugin, Item $rune, Item $item) : ?Item{
        if($rune->isNull() || $item->isNull()){
            return null;
        }

        $rTag = $rune->getNamedTag();
        if($rTag->getString("minicore_rune", "") !== "1"){
            return null;
        }

        $type = $rTag->getString("rune_type", "");
        $level = $rTag->getInt("rune_level", 1);
        if($type === ""){
            return null;
        }

        $rules = (array)$plugin->getConfig()->getNested("runes.rules", []);
        if(!isset($rules[$type])){
            return null;
        }

        $allowed = $rules[$type]["allowed"] ?? [];
        if(is_array($allowed) && count($allowed) > 0){
            $name = strtolower($item->getName());
            $ok = false;
            foreach($allowed as $kw){
                if(is_string($kw) && str_contains($name, strtolower($kw))){
                    $ok = true;
                    break;
                }
            }
            if(!$ok){
                $msg = (string)$plugin->getConfig()->getNested("runes.messages.invalid-target", "§cInvalide.");
                // can't message here without player; just block
                return null;
            }
        }

        $maxRunes = (int)$plugin->getConfig()->getNested("runes.max-runes-per-item", 3);

        $result = clone $item;
        $iTag = $result->getNamedTag();

        $raw = $iTag->getString("minicore_runes", "{}");
        $runes = json_decode($raw, true);
        if(!is_array($runes)){
            $runes = [];
        }

        if(!array_key_exists($type, $runes) && count($runes) >= $maxRunes){
            return null;
        }

        $current = (int)($runes[$type] ?? 0);
        $runes[$type] = max($current, $level);

        $iTag->setString("minicore_runes", json_encode($runes, JSON_UNESCAPED_UNICODE));
        $result->setNamedTag($iTag);

        $lore = [];
        foreach($runes as $t => $lvl){
            $lore[] = "§r§7Rune " . ucfirst((string)$t) . " §f" . self::roman((int)$lvl);
        }
        $lore[] = "§r§8Slots: " . count($runes) . "/" . $maxRunes;
        $result->setLore($lore);

        return $result;
    }

    private static function roman(int $n): string{
        return match($n){
            1 => "I",
            2 => "II",
            3 => "III",
            4 => "IV",
            default => "V"
        };
    }
}
