<?php

namespace Bga\Games\killer\Dices;
use Bga\GameFramework\Bga;
use Bga\GameFramework\Components\ItemManager\ItemLocation;
use Bga\GameFramework\Components\ItemManager\ItemManager;
use Bga\GameFramework\Helpers\Collection;
use Bga\Games\killer\Game;

final class DiceLocation
{
        public const string POOL = 'pool';
        public const string TEMPORARY = 'temporary';
        public const string LAUNCHED = 'launched';
        private function __construct() {}
}
class DiceManager
{
    /** @var ItemManager<Dice> */
    public ItemManager $items;
    private Bga $bga;
    function __construct(
        protected Game $game,
    )
    {
        $this->bga = $game->bga;

        $this->items = $this->bga->itemManagerFactory->createItemManager(
            Dice::class,
            locations: [
                new ItemLocation(DiceLocation::POOL),
                new ItemLocation(DiceLocation::TEMPORARY),
                new ItemLocation(DiceLocation::LAUNCHED),

            ],
        );
    }
    public function initDb(): void
    {
        $this->items->initDb();
    }
    public function setup(int $diceCount = 5): void
    {
        $dices = [];
        for ($i = 0; $i < $diceCount; $i++) {
            $dices[] = [
                'location' => DiceLocation::POOL,
                'value' => 1,
            ];
        }
        $this->items->createItems($dices);
    }

    /**
     * @param int $temporaryNo
     * @return Collection<Dice>
     */
    public function getTemporaryZone(int $temporaryNo) : Collection
    {
       return $this->items->getItemsInLocation([DiceLocation::TEMPORARY, $temporaryNo]);
    }
    /** @return Collection<Dice> */
    public function getLaunchedDice() : Collection
    {
        return $this->items->getItemsInLocation([DiceLocation::LAUNCHED]);
    }
    /** @return Collection<Dice> */
    public function getPoolDice() : Collection
    {
        return $this->items->getItemsInLocation([DiceLocation::POOL]);
    }

    public function gettotalvalue(): int
    {
        $dices = $this->items->getItemsInLocation([DiceLocation::TEMPORARY]);
        $diceTotalValue = 0;
        foreach ($dices as $dice)
        {
            $diceTotalValue += $dice->value;
        }
        return $diceTotalValue;
    }
public function LaunchDices(): Collection
{
    $dices = $this->getPoolDice();
    foreach ($dices as $dice) {
        $dice->value = bga_rand(1,6);
        $this->items->moveItem($dice, DiceLocation::LAUNCHED);
        $this->items->updateItem($dice);
    }
    return $dices;
}
public function Resetdice(): void
{
        $this->items->moveAllItemsInLocation(null, DiceLocation::POOL);

}
    /** @param Collection<Dice> $selectedDices */
    public function lockDices(Collection $selectedDices, int $temporaryNo): void
    {
        $this->items->moveItems($selectedDices, [DiceLocation::TEMPORARY, $temporaryNo]);
        $this->items->moveAllItemsInLocation(DiceLocation::LAUNCHED, DiceLocation::POOL);
    }

}