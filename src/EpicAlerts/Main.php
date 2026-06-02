<?php

declare(strict_types=1);

namespace EpicAlerts;

use pocketmine\plugin\PluginBase;
use pocketmine\event\Listener;

use pocketmine\player\Player;

use pocketmine\utils\TextFormat;

use pocketmine\event\player\PlayerJoinEvent;
use pocketmine\event\player\PlayerQuitEvent;
use pocketmine\event\player\PlayerDeathEvent;

use pocketmine\event\entity\EntityDamageEvent;
use pocketmine\event\entity\EntityDamageByEntityEvent;
use pocketmine\event\entity\EntityDamageByBlockEvent;

use pocketmine\event\entity\EntityTeleportEvent;

class Main extends PluginBase implements Listener{

    public function onEnable() : void{
        $this->saveDefaultConfig();
        $this->getServer()->getPluginManager()->registerEvents($this, $this);
    }

    private function format(string $message, array $replace = []) : string{
        $replace["TIME"] = date($this->getConfig()->get("datetime-format"));
        $replace["TOTALPLAYERS"] = count($this->getServer()->getOnlinePlayers());
        $replace["MAXPLAYERS"] = $this->getServer()->getMaxPlayers();

        foreach($replace as $key => $value){
            $message = str_replace("{" . $key . "}", (string)$value, $message);
        }

        return TextFormat::colorize($message);
    }

    public function onJoin(PlayerJoinEvent $event) : void{
        $player = $event->getPlayer();

        if(!$player->hasPlayedBefore() && $this->getConfig()->getNested("FirstJoin.enabled")){
            $msg = $this->format(
                $this->getConfig()->getNested("FirstJoin.message"),
                ["PLAYER" => $player->getName()]
            );

            if($this->getConfig()->getNested("FirstJoin.broadcast")){
                $this->getServer()->broadcastMessage($msg);
                $event->setJoinMessage("");
            }else{
                $event->setJoinMessage($msg);
            }

            return;
        }

        if($this->getConfig()->getNested("Join.enabled")){
            $msg = $this->format(
                $this->getConfig()->getNested("Join.message"),
                ["PLAYER" => $player->getName()]
            );

            if($this->getConfig()->getNested("Join.broadcast")){
                $this->getServer()->broadcastMessage($msg);
                $event->setJoinMessage("");
            }else{
                $event->setJoinMessage($msg);
            }
        }
    }

    public function onQuit(PlayerQuitEvent $event) : void{
        if(!$this->getConfig()->getNested("Quit.enabled")){
            return;
        }

        $player = $event->getPlayer();

        $msg = $this->format(
            $this->getConfig()->getNested("Quit.message"),
            ["PLAYER" => $player->getName()]
        );

        if($this->getConfig()->getNested("Quit.broadcast")){
            $this->getServer()->broadcastMessage($msg);
            $event->setQuitMessage("");
        }else{
            $event->setQuitMessage($msg);
        }
    }

    public function onWorldChange(EntityTeleportEvent $event) : void{
        $entity = $event->getEntity();

        if(!$entity instanceof Player){
            return;
        }

        if(!$this->getConfig()->getNested("WorldChange.enabled")){
            return;
        }

        $from = $event->getFrom()->getWorld();
        $to = $event->getTo()->getWorld();

        if($from->getFolderName() === $to->getFolderName()){
            return;
        }

        $msg = $this->format(
            $this->getConfig()->getNested("WorldChange.message"),
            [
                "PLAYER" => $entity->getName(),
                "ORIGIN" => $from->getFolderName(),
                "TARGET" => $to->getFolderName()
            ]
        );

        if($this->getConfig()->getNested("WorldChange.broadcast")){
            $this->getServer()->broadcastMessage($msg);
        }
    }

    public function onDeath(PlayerDeathEvent $event) : void{
        if(!$this->getConfig()->getNested("Death.enabled")){
            return;
        }

        $player = $event->getPlayer();
        $cause = $player->getLastDamageCause();

        $message = $this->getConfig()->getNested("Death.default");

        if($cause instanceof EntityDamageEvent){
            switch($cause->getCause()){

                case EntityDamageEvent::CAUSE_CONTACT:
                    $message = $this->getConfig()->getNested("Death.contact");
                    break;

                case EntityDamageEvent::CAUSE_ENTITY_ATTACK:
                    $message = $this->getConfig()->getNested("Death.kill");
                    break;

                case EntityDamageEvent::CAUSE_SUFFOCATION:
                    $message = $this->getConfig()->getNested("Death.suffocation");
                    break;

                case EntityDamageEvent::CAUSE_FALL:
                    $message = $this->getConfig()->getNested("Death.fall");
                    break;

                case EntityDamageEvent::CAUSE_FIRE:
                    $message = $this->getConfig()->getNested("Death.fire");
                    break;

                case EntityDamageEvent::CAUSE_FIRE_TICK:
                    $message = $this->getConfig()->getNested("Death.onfire");
                    break;

                case EntityDamageEvent::CAUSE_LAVA:
                    $message = $this->getConfig()->getNested("Death.lava");
                    break;

                case EntityDamageEvent::CAUSE_DROWNING:
                    $message = $this->getConfig()->getNested("Death.drowning");
                    break;

                case EntityDamageEvent::CAUSE_ENTITY_EXPLOSION:
                case EntityDamageEvent::CAUSE_BLOCK_EXPLOSION:
                    $message = $this->getConfig()->getNested("Death.explosion");
                    break;

                case EntityDamageEvent::CAUSE_VOID:
                    $message = $this->getConfig()->getNested("Death.void");
                    break;

                case EntityDamageEvent::CAUSE_SUICIDE:
                    $message = $this->getConfig()->getNested("Death.suicide");
                    break;

                case EntityDamageEvent::CAUSE_MAGIC:
                    $message = $this->getConfig()->getNested("Death.magic");
                    break;
            }
        }

        $replacements = [
            "PLAYER" => $player->getName(),
            "KILLER" => "Unknown",
            "BLOCK" => "Unknown"
        ];

        if($cause instanceof EntityDamageByEntityEvent){
            $replacements["KILLER"] = $cause->getDamager()->getName();
        }

        if($cause instanceof EntityDamageByBlockEvent && $cause->getDamager() !== null){
            $replacements["BLOCK"] = $cause->getDamager()->getName();
        }

        $msg = $this->format($message, $replacements);

        if($this->getConfig()->getNested("Death.broadcast")){
            $this->getServer()->broadcastMessage($msg);
            $event->setDeathMessage("");
        }else{
            $event->setDeathMessage($msg);
        }
    }
}
