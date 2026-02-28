<?php

declare(strict_types=1);

namespace MiniCore;

use pocketmine\plugin\PluginBase;
use MiniCore\Commands\RuneCommand;
use MiniCore\Commands\RuneForgeCommand;
use muqsit\invmenu\InvMenuHandler;

final class Main extends PluginBase{

    protected function onEnable() : void{
        $this->saveDefaultConfig();

        if(!InvMenuHandler::isRegistered()){
            InvMenuHandler::register($this);
        }

        $this->getServer()->getCommandMap()->register("minicore", new RuneCommand($this));
        $this->getServer()->getCommandMap()->register("minicore", new RuneForgeCommand($this));
    }
}
