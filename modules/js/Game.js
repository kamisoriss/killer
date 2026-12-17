/** @type {typeof globalThis.BgaAnimations} */
const BgaAnimations = await globalThis.importEsmLib('bga-animations', '1.x');
/** @type {typeof globalThis.BgaCards} */
const BgaCards = await globalThis.importEsmLib('bga-cards', '1.x');

class DiceManager extends BgaCards.Manager {
    constructor(game) {
        super({
            animationManager: game.animationManager,
            type: 'killer-dice',
            setupFrontDiv: (dice, div) => {
                const nx = dice.value - 1;
                div.style.backgroundPosition = `${nx * 100 / 5}% 0%`;
                div.dataset.value = dice.value;
                // Affiche le chiffre tant que tu n'as pas mis d'image sprite
                div.textContent = dice.value;
            },
            cardWidth: 64,
            cardHeight: 64,
            cardBorderRadius: '10px',
            isCardVisible: (dice) => !!dice.value,
        });
    }
}

class RollDice {
    constructor(game, bga) {
        this.game = game;
        this.bga = bga;
    }

    onEnteringState(args, isCurrentPlayerActive) {
        this.onPlayerActivationChange(args, isCurrentPlayerActive);
    }

    onLeavingState(args, isCurrentPlayerActive) {
        this.game.launchedStock.setSelectionMode('none');
    }

    onPlayerActivationChange(args, isCurrentPlayerActive) {
        const hasLaunchedDices = this.game.launchedStock.getCards().length > 0;

        if (!hasLaunchedDices) {
            // Phase 1 : Le joueur doit lancer les dés restants de la réserve
            this.bga.statusBar.setTitle(isCurrentPlayerActive ?
                _('${you} must roll the dice') :
                _('${actplayer} must roll the dice')
            );
            this.game.launchedStock.setSelectionMode('none');

            if (isCurrentPlayerActive) {
                this.bga.statusBar.addActionButton(
                    _('Roll the dice'),
                    () => this.bga.actions.performAction('actRollDice')
                );
            }
        } else {
            // Phase 2 : Des dés sont lancés, le joueur doit en garder au moins 1
            this.bga.statusBar.setTitle(isCurrentPlayerActive ?
                _('${you} must keep at least 1 die') :
                _('${actplayer} is choosing dice to keep')
            );
            this.game.launchedStock.setSelectionMode(isCurrentPlayerActive ? 'multiple' : 'none');

            if (isCurrentPlayerActive) {
                this.keepButton = this.bga.statusBar.addActionButton(
                    _('Keep selected dice'),
                    () => this.bga.actions.performAction('actLockDices', {
                        ids: this.game.launchedStock.getSelection().map(dice => dice.id)
                    }),
                    { disabled: this.game.launchedStock.getSelection().length === 0 }
                );
            }
        }
    }

    onDiceSelectionChange(selectedDices) {
        if (this.keepButton) {
            this.keepButton.disabled = selectedDices.length === 0;
        }
    }
}

class Attack {
    constructor(game, bga) {
        this.game = game;
        this.bga = bga;
    }

    onEnteringState(args, isCurrentPlayerActive) {
        this.onPlayerActivationChange(args, isCurrentPlayerActive);
    }

    onLeavingState(args, isCurrentPlayerActive) {}

    onPlayerActivationChange(args, isCurrentPlayerActive) {
        const attackValue = args?.attackValue ?? '?';
        this.bga.statusBar.setTitle(isCurrentPlayerActive ?
            _('${you} must choose an opponent to attack (with ${attackValue}s)').replace('${attackValue}', attackValue) :
            _('${actplayer} is choosing a target to attack')
        );

        if (isCurrentPlayerActive) {
            const currentPlayerId = Number(this.bga.players.getCurrentPlayerId());
            Object.values(this.game.gamedatas.players).forEach(player => {
                // On crée un bouton d'attaque pour chaque adversaire (pas soi-même)
                if (Number(player.id) !== currentPlayerId) {
                    this.bga.statusBar.addActionButton(
                        _('Attack ${player}').replace('${player}', player.name ?? `Player ${player.no}`),
                        () => this.bga.actions.performAction('actAttack', {
                            targetPlayerNo: Number(player.no)
                        })
                    );
                }
            });
        }
    }
}

export class Game {
    constructor(bga) {
        this.bga = bga;

        // Enregistrement des états interactifs
        this.RollDice = new RollDice(this, bga);
        this.bga.states.register('RollDice', this.RollDice);

        this.Attack = new Attack(this, bga);
        this.bga.states.register('Attack', this.Attack);
    }

    setup(gamedatas) {
        this.gamedatas = gamedatas;
        this.animationManager = new BgaAnimations.Manager({
            animationsActive: () => this.bga.gameui.bgaAnimationsActive(),
        });
        this.diceManager = new DiceManager(this);

        // Création des 3 zones de dés sur la table
        this.bga.gameArea.getElement().insertAdjacentHTML('beforeend', `
            <div id="killer-board">
                <div class="dice-zone whiteblock">
                    <strong>${_('Dice pool (to roll)')}</strong>
                    <div id="pool-dices"></div>
                </div>
                <div class="dice-zone whiteblock">
                    <strong>${_('Rolled dice (click to select)')}</strong>
                    <div id="launched-dices"></div>
                </div>
                <div class="dice-zone whiteblock">
                    <strong>${_('Kept dice (Total: ')}<span id="kept-total">0</span>)</strong>
                    <div id="temporary-dices"></div>
                </div>
            </div>
        `);

        this.poolStock = new BgaCards.LineStock(this.diceManager, document.getElementById('pool-dices'));
        this.launchedStock = new BgaCards.LineStock(this.diceManager, document.getElementById('launched-dices'));
        this.temporaryStock = new BgaCards.LineStock(this.diceManager, document.getElementById('temporary-dices'));

        // Chargement de l'état initial (ou après F5)
        this.poolStock.addCards(gamedatas.poolDices ?? []);
        this.launchedStock.addCards(gamedatas.launchedDices ?? []);
        this.temporaryStock.addCards(gamedatas.temporaryDices ?? []);
        this.updateKeptTotal();

        // Active ou désactive le bouton "Garder" quand on clique sur les dés lancés
        this.launchedStock.onSelectionChange = (selectedDices) => {
            this.bga.states.getCurrentMainStateClass()?.onDiceSelectionChange?.(selectedDices);
        };

        this.setupNotifications();
    }

    updateKeptTotal() {
        const total = this.temporaryStock.getCards().reduce((sum, dice) => sum + Number(dice.value), 0);
        const span = document.getElementById('kept-total');
        if (span) span.textContent = total;
    }

    setupNotifications() {
        this.bga.notifications.setupPromiseNotifications({
            logger: console.log
        });
    }

    async notif_dicesRolled(args) {
        // Met à jour la valeur des dés puis les déplace dans la zone lancée
        args.dices.forEach(dice => this.diceManager.updateCardInformations(dice));
        await this.launchedStock.addCards(args.dices);
        // Rafraîchit la barre de boutons pour passer de "Lancer" à "Garder"
        this.bga.states.getCurrentMainStateClass()?.onPlayerActivationChange?.(
            {},
            this.bga.players.isCurrentPlayerActive()
        );
    }

    async notif_dicesLocked(args) {
        await this.temporaryStock.addCards(args.lockedDices);
        await this.poolStock.addCards(args.poolDices);
        this.updateKeptTotal();
    }

    async notif_turnEnded(args) {
        // Remet tous les dés dans la réserve visuelle pour le joueur suivant
        const allDices = [
            ...this.launchedStock.getCards(),
            ...this.temporaryStock.getCards()
        ];
        await this.poolStock.addCards(allDices);
        this.updateKeptTotal();
    }
}
