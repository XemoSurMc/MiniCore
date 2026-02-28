<?php

declare(strict_types=1);

namespace MiniCore\Runes;

use MiniCore\Main;
use muqsit\invmenu\InvMenu;
use muqsit\invmenu\type\InvMenuTypeIds;
use muqsit\invmenu\transaction\InvMenuTransaction;
use muqsit\invmenu\transaction\InvMenuTransactionResult;
use pocketmine\item\VanillaItems;
use pocketmine\player\Player;

final class RuneForgeMenu{

    public function __construct(private Main $plugin){}

    public function send(Player $player) : void{
        $menu = InvMenu::create(InvMenuTypeIds::TYPE_CHEST); // 27 slots, most compatible
        $menu->setName((string)$this->plugin->getConfig()->getNested("runeforge.title", "§r§6RuneForge"));

        $inv = $menu->getInventory();

        // Layout
        $pane = VanillaItems::GLASS_PANE()->setCustomName("§r ");
        for($i = 0; $i < 27; $i++){
            $inv->setItem($i, $pane);
        }

        $runeSlot = (int)$this->plugin->getConfig()->getNested("runeforge.slots.rune", 11);
        $itemSlot = (int)$this->plugin->getConfig()->getNested("runeforge.slots.item", 15);
        $outSlot  = (int)$this->plugin->getConfig()->getNested("runeforge.slots.result", 13);

        $inv->setItem($runeSlot, VanillaItems::AIR());
        $inv->setItem($itemSlot, VanillaItems::AIR());

        $preview = VanillaItems::PAPER()->setCustomName("§r§eRésultat");
        $preview->setLore(["§r§7Mets une rune + un item"]);
        $inv->setItem($outSlot, $preview);

        $menu->setListener(function(InvMenuTransaction $tx) use ($inv, $runeSlot, $itemSlot, $outSlot) : InvMenuTransactionResult{
            $p = $tx->getPlayer();
            $slot = $tx->getAction()->getSlot();

            if(!in_array($slot, [$runeSlot, $itemSlot, $outSlot], true)){
                return $tx->discard();
            }

            if($slot === $outSlot){
                $rune = $inv->getItem($runeSlot);
                $item = $inv->getItem($itemSlot);

                $result = RuneUtils::buildResult($this->plugin, $rune, $item);
                if($result === null){
                    return $tx->discard();
                }

                $rc = $rune->getCount();
                $inv->setItem($runeSlot, $rc > 1 ? $rune->setCount($rc - 1) : VanillaItems::AIR());
                $inv->setItem($itemSlot, VanillaItems::AIR());

                $p->getInventory()->addItem($result);

                $inv->setItem($outSlot, VanillaItems::PAPER()->setCustomName("§r§eRésultat")->setLore(["§r§7Mets une rune + un item"]));

                $msg = (string)$this->plugin->getConfig()->getNested("runes.messages.applied", "§aRune appliquée sur {item} !");
                $p->sendMessage(str_replace("{item}", $item->getName(), $msg));

                return $tx->discard();
            }

            $this->plugin->getScheduler()->scheduleDelayedTask(new \pocketmine\scheduler\ClosureTask(function() use ($inv, $runeSlot, $itemSlot, $outSlot) : void{
                $rune = $inv->getItem($runeSlot);
                $item = $inv->getItem($itemSlot);
                $result = RuneUtils::buildResult($this->plugin, $rune, $item);

                if($result === null){
                    $preview = VanillaItems::PAPER()->setCustomName("§r§eRésultat");
                    $preview->setLore(["§r§7Mets une rune + un item"]);
                    $inv->setItem($outSlot, $preview);
                }else{
                    $inv->setItem($outSlot, $result);
                }
            }), 1);

            return $tx->continue();
        });

        $menu->send($player);
    }
}
