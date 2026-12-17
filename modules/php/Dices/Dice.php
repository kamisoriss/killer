<?php
declare(strict_types=1);

namespace Bga\Games\killer\Dices;
use Bga\GameFramework\Components\ItemManager\Item;
use Bga\GameFramework\Components\ItemManager\ItemField;
use Bga\GameFramework\Components\ItemManager\ItemFieldKind;

#[Item]
class Dice
{
    #[ItemField(kind: ItemFieldKind::ID)]
    public int $id;
    #[ItemField(kind: ItemFieldKind::LOCATION, locationIndex: 0)]
    public string $location;

    #[ItemField(kind: ItemFieldKind::LOCATION, locationIndex: 1)]
    public int|null $locationArg;
    #[ItemField(kind: ItemFieldKind::ORDER)]
    public int $order;
    #[ItemField]
    public int $value;
}