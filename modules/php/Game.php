<?php
declare(strict_types=1);

namespace Bga\Games\killer;

use Bga\GameFramework\Table;
use Bga\Games\killer\Dices\DiceManager;
use Bga\Games\killer\States\Initpv;
use Bga\Games\killer\States\RollDice;

class Game extends Table
{
    public DiceManager $diceManager;
    public static array $CARD_TYPES;

    public function __construct()
    {
        parent::__construct();
        $this->diceManager = new DiceManager($this);
        $this->bga->playerScore->setUseNo(true);
        $this->bga->notify->setUseNo(true);
        $this->bga->notify->alwaysMergePrivate();
        $this->bga->playerStats->setUseNo(true);
        $this->bga->notify->addDecorator(function (string $message, array $args)
        {
            if (isset($args['playerNo']) && !isset($args['player_name']) && str_contains($message, '${player_name}')) {
                $args['player_name'] = $this->getPlayerNameById($this->getPlayerIdByNo($args['playerNo']));
            }

            return $args;
        });
    }

    /**
     * Compute and return the current game progression.
     *
     * The number returned must be an integer between 0 and 100.
     *
     * This method is called each time we are in a game state with the "updateGameProgression" property set to true.
     *
     * @return int
     */
    public function getGameProgression(): int
    {
        $minScore = max(0, $this->bga->playerScore->getMin());
        return (int) min(100, round((30 - $minScore) / 30 * 100));
    }


    /**
     * Migrate database.
     *
     * You don't have to care about this until your game has been published on BGA. Once your game is on BGA, this
     * method is called everytime the system detects a game running with your old database scheme. In this case, if you
     * change your database scheme, you just have to apply the needed changes in order to update the game database and
     * allow the game to continue to run with your new version.
     *
     * @param int $from_version
     * @return void
     */
    public function upgradeTableDb($from_version)
    {
//       if ($from_version <= 1404301345)
//       {
//            // ! important ! Use `DBPREFIX_<table_name>` for all tables
//
//            $sql = "ALTER TABLE `DBPREFIX_xxxxxxx` ....";
//            $this->applyDbUpgradeToAllDB( $sql );
//       }
//
//       if ($from_version <= 1405061421)
//       {
//            // ! important ! Use `DBPREFIX_<table_name>` for all tables
//
//            $sql = "CREATE TABLE `DBPREFIX_xxxxxxx` ....";
//            $this->applyDbUpgradeToAllDB( $sql );
//       }
    }

    /*
     * Gather all information about current game situation (visible by the current player).
     *
     * The method is called each time the game interface is displayed to a player, i.e.:
     *
     * - when the game starts
     * - when a player refreshes the game page (F5)
     */
    protected function getAllDatas(?int $currentPlayerNo): array
    {
        $result = [];
        // WARNING: We must only return information visible by the current player (using $currentPlayerId).

        $result["players"] = array_map(
            static fn (array $player): array => [
                "id" => (int)$player["player_id"],
                "no" => (int)$player["player_no"],
            ],
            $this->loadPlayersBasicInfos(),
        );
            $result['poolDices'] = $this->diceManager->getPoolDice()->values();
            $result['launchedDices'] = $this->diceManager->getLaunchedDice()->values();
            $result['temporaryDices'] = $this->diceManager->items->getItemsInLocation(['temporary'])->values();

        return $result;
    }

    /**
     * This method is called only once, when a new game is launched. In this method, you must setup the game
     *  according to the game rules, so that the game is ready to be played.
     */
    protected function setupNewGame($players, $options = []): string
    {
        $this->diceManager->initDb();
        $gameinfos = $this->getGameinfos();
        $default_colors = $gameinfos['player_colors'];

        $query_values = [];
        foreach ($players as $player_id => $player) {
            // Now you can access both $player_id and $player array
            $query_values[] = vsprintf("(%s, '%s', '%s')", [
                $player_id,
                array_shift($default_colors),
                addslashes($player["player_name"]),
            ]);
        }

        // Create players based on generic information.
        //
        // NOTE: You can add extra field on player table in the database (see dbmodel.sql) and initialize
        // additional fields directly here.
        static::DbQuery(
            sprintf(
                "INSERT INTO `player` (`player_id`, `player_color`, `player_name`) VALUES %s",
                implode(",", $query_values)
            )
        );

        $this->reattributeColorsBasedOnPreferences($players, $gameinfos["player_colors"]);
        $this->reloadPlayersBasicInfos();

        $this->diceManager->setup();
        $this->activeNextPlayer();
        $this->bga->globals->set('isInitPhase', true);
        return RollDice::class;
    }

    /*
    Example of a debug function that moves a card of the given type into a player's hand. This assumes $this->cards is an ItemManager.
    public function debug_setCardInHand(int $cardType, int $playerId) {
        $card = $this->cards->getItemsByFieldName('type', $cardType, limit: 1)->first();
        if ($card !== null) {
            $this->cards->moveItem($card, ['hand', $playerId]);
        }
    }
    */
}
