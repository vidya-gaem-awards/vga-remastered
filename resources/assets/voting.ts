import './bootstrap.js';
import './styles/voting.scss';

// The voting page has its own layout (base/voting.blade.php): no Bootstrap or jQuery UI, just jQuery.
import $ from 'jquery';
const jQuery = $;

import {EditorView, basicSetup, minimalSetup} from "codemirror";
import {css} from "@codemirror/lang-css"

declare var votingEnabled: boolean;
declare var lastVotes: any;
declare var currentAward: string;
declare var postURL: string;
declare const lootboxSettings: any;
declare const lootboxTiers: any;
declare const rewards: Record<string, Item>;
declare const lootboxTest: null | number;
declare const lootboxItemUpdateUrl: string | undefined;

// Elements used by this script are marked with data-js attributes.
// Classes are for styling only and must not be used as JS selectors.

if (lootboxTest) {
    const updateListenerExtension = EditorView.updateListener.of((update) => {
      if (update.docChanged) {
        $('[data-js="lootbox-css-input"]').val(update.state.doc.toString());
        $('[data-js="lootbox-editor-style"]').text(update.state.doc.toString());
      }
    });

    let editor = new EditorView({
        doc: $('[data-js="lootbox-editor-style"]').text().trim(),
        extensions: [
            basicSetup,
            css(),
            EditorView.lineWrapping,
            updateListenerExtension
        ],
        parent: $('[data-js="lootbox-css-editor"]')[0],
    });
}

interface File {
  fullFilename: string;
  id: number;
  relativePath: string;
  url: string;
}

interface Item {
  absoluteDropChance: any;
  additionalFiles: File[];
  buddie: boolean;
  css: boolean;
  cssContents: string | null;
  dropChance: any;
  extra: any;
  id: number;
  image: File;
  music: boolean;
  musicFile: File | null;
  name: string;
  slug: string;
  tier: number;
  year: string;
}

let previousLockExists = lastVotes.length > 1;
let showRewardsOnSubmit: boolean = false;
let music: HTMLAudioElement;
let canPlayAudio: boolean;
let usingWinamp: boolean = false;
let inventory;
let lootboxTestSlug: string | null = null;

function onDumbShit(cb) {
    var input = '';
    var key = '38384040373937396665';
    document.addEventListener('keydown', function (e) {
        input += ("" + e.keyCode);
        if (input === key) {
            return cb();
        }
        if (!key.indexOf(input)) return;
        input = ("" + e.keyCode);
    });
}


// OwO what's this?
onDumbShit(function () {
    var audio = new Audio('/ogg/box-earned.ogg');
    audio.play();

    $('[data-js="cheat-code-section"]').prop('hidden', false);
});

function getRandomInt(min, max) {
    min = Math.ceil(min);
    max = Math.floor(max);
    return Math.floor(Math.random() * (max - min)) + min; //The maximum is exclusive and the minimum is inclusive
}

function reset() {
    localStorageRemove('ignoreRewards');
}

function resetCSS() {
    const $html = $('html');
    if ($html.attr('data-css')) {
        $html.removeClass('reward-' + $html.attr('data-css'));
        $html.removeAttr('data-css');
    }
    $('[data-js="item-action"][data-type="css"]').attr('aria-pressed', 'false');
    $('[data-js="lootbox-css-status"]').removeAttr('data-active');
    $('[data-js="lootbox-css-toggle"]').prop('checked', false);
    $('[data-js="lootbox-css-status-label"]').text('Inactive');

    localStorageRemove('activeCSS');
}

function resetMusic() {
    if (music) {
        music.pause();
        music.currentTime = 0;
    }
    if (localStorage.getItem('activeMusic')) {
        localStorageRemove('activeMusic');
    }

    $('[data-js="item-action"][data-type="music"]').attr('aria-pressed', 'false');
}

function resetBuddie() {
    $('[data-js="reward-buddie"]').prop('hidden', true).removeAttr('src');
    if (localStorage.getItem('activeBuddie')) {
        localStorageRemove('activeBuddie');
    }

    $('[data-js="item-action"][data-type="buddie"]').attr('aria-pressed', 'false');
}

function resetRewards() {
    resetCSS();
    resetMusic();
    resetBuddie();
}

function getTextNodesIn(el) {
    return $(el).find(":not(iframe)").addBack().contents().filter(function() {
        return this.nodeType === 3;
    });
}

declare interface String {
    shuffle() : string;
}

function shuffleString(string) {
    var a = string.split(""),
        n = a.length;

    for(var i = n - 1; i > 0; i--) {
        var j = Math.floor(Math.random() * (i + 1));
        var tmp = a[i];
        a[i] = a[j];
        a[j] = tmp;
    }
    return a.join("");
};

function shuffleTextNodes(el) {
    var nodes = getTextNodesIn(el);
    $.each(nodes, function () {
        this.textContent = shuffleString(this.textContent);
    });
}

function localStorageSet(key: string, value: string) {
  if (lootboxTest) {
    return;
  }

  localStorage.setItem(key, value);
}

function localStorageRemove(key: string) {
  if (lootboxTest) {
    return;
  }

  localStorage.removeItem(key);
}

function migrateInventory() {
  let inventoryJson = lootboxTest ? null : localStorage.getItem('inventory');

  if (inventoryJson) {
    inventory = JSON.parse(inventoryJson);
  }

  if (inventory && inventory.version < 4) {
    localStorage.clear();
    inventory = null;
  }

  if (!inventory) {
    inventory = {
      'version': 4,
      'shekels': 0,
      'unlocks': [],
      'unlockKeys': []
    };

    localStorageSet('inventory', JSON.stringify(inventory));
  }
}

declare global {
    interface Window {
        cheat(code: string): void;
    }
}

jQuery(function () {
    // If there's no award currently selected, none of this code is relevant.
    if (!currentAward) {
        return;
    }

    $.ajaxSetup({
        headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
        }
    });

    canPlayAudio = new Audio().canPlayType('audio/ogg') !== '';

    migrateInventory();

    if (lootboxTest) {
        lootboxTestSlug = Object.values(rewards).find(r => r.id === lootboxTest).slug;
        addRewardToInventory(lootboxTestSlug);
        inventory['shekels'] = 1000;
        // for (const reward of Object.keys(rewards)) {
        //     addRewardToInventory(reward);
        // }
    }

    const lootboxCost = lootboxTest ? 1 : lootboxSettings.cost;

    $('[data-js="lootbox-cost"]').text(lootboxCost);

    function updateInventory() {
        localStorageSet('inventory', JSON.stringify(inventory));
        $('[data-js="shekel-count"] [data-js="item-name"]').text(inventory['shekels'] + ' shekels');

        $('[data-js="buy-lootbox"]').prop('disabled', !(lootboxTest || inventory['shekels'] >= lootboxCost));

        $('[data-js="inventory-item"]').remove();

        for (var i = 0; i < inventory.unlockKeys.length; i++) {
            var reward = rewards[inventory.unlockKeys[i]];
            if (reward === undefined) {
                console.error('Reward is undefined!', i, inventory.unlockKeys[i]);
                continue;
            }
            const template = $('[data-js="inventory-item-template"]')[0] as HTMLTemplateElement;
            var element = $(template.content.firstElementChild.cloneNode(true) as HTMLElement);
            element.attr('data-id', reward.id);
            element.attr('data-short-name', reward.slug);
            element.find('[data-js="item-image"]').attr('src', reward.image.url);
            element.find('[data-js="item-name"]').text(reward.name);
            element.find('[data-js="item-action"]').attr('data-id', reward.slug);

            if (reward.slug === 'nothing') {
                element.find('[data-js="item-action"][data-type="buddie"]').text('Equip');
            }

            if (!reward.music) {
                element.find('[data-js="item-action"][data-type="music"]').remove();
            }

            if (!reward.css) {
                element.find('[data-js="item-action"][data-type="css"]').remove();
            }

            element.find('[data-js="item-action"][data-type="css"]').attr('aria-pressed', String(localStorage.getItem('activeCSS') === reward.slug));
            element.find('[data-js="item-action"][data-type="music"]').attr('aria-pressed', String(localStorage.getItem('activeMusic') === reward.slug));

            if (lootboxTest) {
                element.find('[data-js="item-action"][data-type="buddie"]').attr('aria-pressed', String(lootboxTest === reward.id));
            } else {
                element.find('[data-js="item-action"][data-type="buddie"]').attr('aria-pressed', String(localStorage.getItem('activeBuddie') === reward.slug));
            }

            if (reward.extra) {
                element.attr('data-encrypted', '');
            }

            element.appendTo($('[data-js="inventory-grid"]'));
        }
    }

    updateInventory();

    $('[data-js="shekel-count"]').prop('hidden', false);

    if (!lootboxTest && localStorage.getItem('activeCSS')) {
        activateCss(localStorage.getItem('activeCSS'));
    }

    function tryToPlayMusicAutomatically() {
        playMusic(localStorage.getItem('activeMusic'), true).catch(() => {
            let clickHandler = (event: JQuery.ClickEvent) => {
                $(document).off('click', clickHandler);

                const element = $(event.target);
                if (element.closest('[data-js="item-action"][data-type="music"]').length > 0) {
                    return;
                }

                if (localStorage.getItem('activeMusic')) {
                    playMusic(localStorage.getItem('activeMusic'), true);
                }
            }

            $(document).on('click', clickHandler);
        });

        $(`[data-js="item-action"][data-type="music"][data-id="${localStorage.getItem('activeMusic')}"]`).attr('aria-pressed', 'true');
    }

    if (localStorage.getItem('activeMusic') && !localStorage.getItem('muteMusic') && !lootboxTest) {
        tryToPlayMusicAutomatically();
    }

    if (lootboxTest) {
        activateBuddie(lootboxTestSlug);
    } else if (localStorage.getItem('activeBuddie')) {
        activateBuddie(localStorage.getItem('activeBuddie'));
    }

    $('[data-js="inventory-grid"]').on('click', '[data-js="item-action"]', function () {
        var id = $(this).attr('data-id');

        const button = $(this).attr('data-type');
        const alreadyActive = $(this).attr('aria-pressed') === 'true';

        if (id === undefined) {
            return;
        }

        var reward = rewards[id];

        if (id === 'nothing') {
            resetRewards();
        }

        if (id === 'clamburger') {
            shuffleTextNodes($('div'));
        }

        if (reward.extra) {
            const a = document.createElement("a");
            document.body.appendChild(a);
            a.href = reward.extra;
            a.setAttribute('target', '_blank');
            a.setAttribute("download", "");
            a.click();
            document.body.removeChild(a);

            return;
        }

        if (reward.css && button === 'css') {
            if (alreadyActive) {
                resetCSS();
            } else {
                activateCss(id);
                localStorageSet('activeCSS', id);
            }
        }

        if (id !== 'nothing' && button === 'buddie') {
            if (alreadyActive) {
                resetBuddie();
            } else {
                activateBuddie(id);
                localStorageSet('activeBuddie', id);
            }
        }

        if (reward.music && button === 'music') {
            if (alreadyActive) {
                resetMusic();
            } else if (!canPlayAudio) {
                alert("Your browser doesn't support OGG audio, so reward music can't be played.");
            } else {
                activateMusic(id);
                localStorageSet('activeMusic', id);
                localStorageRemove('muteMusic');
            }
        }
    });


    $('[data-js="mute-music"]').on('click', function () {
        resetMusic();

        $(this).prop('hidden', true);
    });

    $('[data-js="cheat-code"]').on('submit', function (event) {
        event.preventDefault();
        var code = String($('[data-js="cheat-code-input"]').val());

        processCheat(code);
    });

    function processCheat(code) {
        $('[data-js="cheat-code-input"]').val('');
        if (code === 'rosebud') {
            inventory['shekels'] += 1000;
            playCheatMusic(true);
            $('[data-js="cheat-code-input"]').val('rosebud');
        } else if (code === 'motherlode') {
            inventory['shekels'] += 50000;
            playCheatMusic(true);
        } else if (code === 'idkfa') {
            addRewardToInventory('cacodemon');
            playCheatMusic(true);
        } else if (code === 'impulse 101') {
            for (const reward of Object.keys(rewards)) {
                addRewardToInventory(reward);
            }
            playCheatMusic(true);
        } else if (code.substring(0, 4) === 'gib ' && rewards[code.substring(4)]) {
            addRewardToInventory(code.substring(4));
            playCheatMusic(true);
        }
        updateInventory();
    }

    window.cheat = processCheat;

    function playCheatMusic(markAsCheater) {
        var sound = new Audio("/ogg/box-earned.ogg");
        sound.volume = 0.25;
        sound.play();

        if (markAsCheater) {
            localStorageSet('casual', '1');
            // $('#inventory').find('h1').text('Filthy casual detected');
        }
    }

    function playMusic(id, showButton): Promise<void> {
        var reward = rewards[id];
        if (!reward.musicFile) {
            return;
        }

        if (music) {
            music.pause();
            music.currentTime = 0;
        }

        if (showButton) {
            $('[data-js="mute-music"]').prop('hidden', false);
        }

        music = new Audio(reward.musicFile.url);
        music.volume = 0.5;

        return music.play();
    }

    function activateBuddie(slug: string) {
        $('[data-js="reward-buddie"]').attr('src', rewards[slug].image.url).prop('hidden', false);

        $('[data-js="item-action"][data-type="buddie"]').attr('aria-pressed', 'false');
        $(`[data-js="item-action"][data-type="buddie"][data-id="${slug}"]`).attr('aria-pressed', 'true');
    }

    function activateMusic(slug: string) {
        playMusic(slug, true).then(() => {
            $('[data-js="item-action"][data-type="music"]').attr('aria-pressed', 'false');
            $(`[data-js="item-action"][data-type="music"][data-id="${slug}"]`).attr('aria-pressed', 'true');
        }).catch(e => {
            alert('Failed to play music: ' + e.name);
            console.log('Failed to play music', e.name);
        });
    }

    function activateCss(slug: string) {
        const $html = $('html');
        if ($html.attr('data-css')) {
            $html.removeClass('reward-' + $html.attr('data-css'));
        }
        $html.attr('data-css', slug);
        $html.addClass('reward-' + slug);

        $('[data-js="item-action"][data-type="css"]').attr('aria-pressed', 'false');
        $(`[data-js="item-action"][data-type="css"][data-id="${slug}"]`).attr('aria-pressed', 'true');

        if (slug === lootboxTestSlug) {
            $('[data-js="lootbox-css-status"]').attr('data-active', '');
            $('[data-js="lootbox-css-toggle"]').prop('checked', true);
            $('[data-js="lootbox-css-status-label"]').text('Active');
        }
    }

    $('[data-js="buy-lootbox"]').on('click', function () {
        if (inventory['shekels'] < lootboxCost) {
            return;
        }

        openLootboxRewards(true);
        inventory['shekels'] -= lootboxCost;
        updateInventory();
    });

    if (localStorage.getItem('ignoreRewards') && !lootboxTest) {
        $('[data-js="restore-drops"]').prop('disabled', false);
    }

    if ((!localStorage.getItem('ignoreRewards') && lastVotes.length === 0) || lootboxTest) {
        showRewardsOnSubmit = true;
    }

    $('[data-js="unequip-all"]').on('click', function (event) {
        resetRewards();
    });

    $('[data-js="restore-drops"]').on('click', function (event) {
        event.preventDefault();
        $(this).prop('disabled', true);
        localStorageRemove('ignoreRewards');
        if (lastVotes.length === 0) {
            showRewardsOnSubmit = true;
        }
        alert('Your drops have been restored.');
    });

    // Played as each reward appears. Each play uses its own copy, so a sound still playing isn't cut off by the next.
    var lootboxSound = new Audio("/ogg/gunpickup.ogg");
    lootboxSound.volume = 0.25;

    var showNewLoot = function showNewLoot(i) {
        const sound = lootboxSound.cloneNode() as HTMLAudioElement;
        sound.volume = lootboxSound.volume;
        sound.play();

        const $slot = $('[data-js="loot-slot"]').eq(i);
        $slot.find('[data-js="loot-sprite"]').prop('hidden', true);

        const $item = $slot.find('[data-js="loot-item"]');
        $item.prop('hidden', false);

        var title = $item.find('[data-js="item-name"]');
        var image = $item.find('[data-js="item-image"]');

        var reward = pendingItems.pop();

        $item.removeAttr('data-encrypted');

        if (reward.type === 'item') {
            var item = rewards[reward.item.slug];

            if (item.extra) {
                $item.attr('data-encrypted', '');
            }

            addRewardToInventory(item.slug);
            image.attr('src', item.image.url);
            title.text(item.name);
        } else if (reward.type === 'shekels') {
            var shekelCount = reward.amount;
            inventory['shekels'] += shekelCount;
            image.attr('src', '/img/dosh.png');
            title.text(shekelCount + " shekels");
        }

        updateInventory();
    };

    function addRewardToInventory(choice) {
        var reward = rewards[choice];
        if ($.inArray(reward.slug, inventory['unlockKeys']) === -1) {
            inventory['unlocks'][reward.slug] = 1;
            inventory['unlockKeys'].push(reward.slug);
        } else {
            inventory['unlocks'][reward.slug]++;
        }
    }

    $('[data-js="unbox"]').on('click', function () {
        if (lootboxRevealAudio) {
            lootboxRevealAudio.pause();
            lootboxRevealAudio = null;
        }

        // The first reward appears straight away, then one every 0.4s. The collect buttons come with the last.
        $(this).prop('hidden', true);

        const revealGap = 400;
        showNewLoot(0);
        setTimeout(showNewLoot, revealGap, 1);
        setTimeout(function () {
            showNewLoot(2);
            $('[data-js="loot-collect"]').prop('hidden', false);
        }, revealGap * 2);
    });

    const lootModal = document.querySelector<HTMLDialogElement>('[data-js="loot-modal"]');

    // Esc closes the dialog only once the lootbox has been opened, so it can't be lost unopened.
    lootModal?.addEventListener('cancel', function (event) {
        if (!$('[data-js="unbox"]').prop('hidden')) {
            event.preventDefault();
        }
    });

    $('[data-js="never-show-again"]').on('click', function () {
        localStorageSet('ignoreRewards', 'true');
        lootModal.close();
        $('[data-js="restore-drops"]').prop('disabled', false);
    });

    var pendingItems = [];

    let lootboxRevealAudio: HTMLAudioElement;

    // `test` asks the server not to save the rewards (used by the lootbox editor and the local test panel).
    function openLootboxRewards(force, test = false) {
        if (!force && !showRewardsOnSubmit) {
            return;
        }

        $('[data-js="unbox"]').prop('hidden', false);
        $('[data-js="loot-collect"]').prop('hidden', true);
        $('[data-js="loot-item"]').prop('hidden', true);

        // Each slot shows a random chest (the 2020-2022 lootboxes) until it is opened.
        const chests = ['vga', 'pubg', 'ow', 'tf2', 'csgo', 'apex', 'fifa'];

        $('[data-js="loot-sprite"]').each(function () {
            const chest = chests[getRandomInt(0, chests.length)];
            $(this).attr('src', '/img/lootbox-' + chest + '.png')
                .prop('hidden', false);
        });

        lootModal?.showModal();

        // Played when the lootbox modal appears
        lootboxRevealAudio = new Audio('/ogg/bustcrate.ogg');
        lootboxRevealAudio.volume = 0.10;
        lootboxRevealAudio.play();

        showRewardsOnSubmit = false;

        $('[data-js="unbox"]').prop('disabled', true);

        const url = (lootboxTest || test) ? '/inventory/purchase-lootbox?test=1' : '/inventory/purchase-lootbox';

        $.post(url).then(data => {
            pendingItems = data.rewards;
            for (const reward of pendingItems) {
                if (reward.type !== 'item') {
                    continue;
                }
                if (!rewards[reward.item.slug]) {
                    rewards[reward.item.slug] = reward.item;
                }
            }
        }).always(() => {
            $('[data-js="unbox"]').prop('disabled', false);
        });
    }

    var votesChanged = false;

    var resetButton = $('[data-js="vote-reset"]');
    var submitButton = $('[data-js="vote-submit"]');

    var topArea = $('[data-js="pool"]');
    var bottomArea = $('[data-js="ballot"]');
    var bottomAreaContainer = $('[data-js="ballot-section"]');

    function nomineeCard(id): JQuery<HTMLElement> {
        return $('[data-js="nominee"]').filter(`[data-nominee="${id}"]`);
    }

    // Clicking a nominee moves it between the pool and the end of the ballot.
    if (votingEnabled) {
        $('[data-js="nominee"]').on('click', function (event) {

            let target = event.originalEvent.target as HTMLElement;

            if (target.localName === 'a') {
                return;
            }

            if (!$.contains(topArea[0], this)) {
                $(this).detach().appendTo(topArea);
            } else {
                $(this).detach().appendTo(bottomArea);
            }

            updateNumbers();
            unlockVotes();
        });
    }

    moveNomineesBack(false);

    // Update interface to indicate that the votes have been succesfully submitted and changed.
    function lockVotes() {
        bottomAreaContainer.attr('data-locked', '');
        $('[data-js="ballot-title"]').text("Your Votes");
        submitButton.prop('hidden', true).attr('title', 'Saved!');
        $('[data-js="votes-saved"]').prop('hidden', false);

        previousLockExists = true;
        votesChanged = false;
    }

    // Update interface to indicate that there have been changes since the last submitted vote.
    function unlockVotes() {
        bottomAreaContainer.removeAttr('data-locked');
        $('[data-js="ballot-title"]').text("Your Votes (unsaved)");
        submitButton.prop('hidden', false).attr('title', 'Submit Votes');
        $('[data-js="votes-saved"]').prop('hidden', true);
        votesChanged = true;
    }

    function getOrdinal(number) {
        return number + (['st', 'nd', 'rd'][((number+90) % 100 - 10) % 10 - 1] || 'th');
    }

    // Syncs each nominee card's data-zone with the area it's in, and updates the preference numbers.
    function updateNumbers() {
        topArea.find('[data-js="nominee"]').attr('data-zone', 'pool');

        const ballotCards = bottomArea.find('[data-js="nominee"]');
        ballotCards.each(function (index) {
            $(this).attr('data-zone', 'ballot');
            $(this).find('[data-js="nominee-rank"]').text('#' + (index + 1));
        });

        $('[data-js="next-preference"]').text(getOrdinal(ballotCards.length + 1));
    }

    // Resets all nominees back to the user's last submitted vote.
    // If there is no last submitted vote, or if resetAll is set to true, will move all nominees back into the top pane.
    function moveNomineesBack(resetAll) {
        bottomArea.find('[data-js="nominee"]').each(function () {
            var element = $(this);
            element.detach().appendTo(topArea);
        });

        if (!resetAll) {
            for (var i = 1; i < lastVotes.length; i++) {
                var element = nomineeCard(lastVotes[i]);
                element.detach().appendTo(bottomArea);
            }
        }
        resetTopArea();
        updateNumbers();

        if (previousLockExists) {
            lockVotes();
        }
    }

    // Resets the top nominee pane to its original configuration.
    function resetTopArea() {
        var nominees = topArea.find('[data-js="nominee"]').detach();

        nominees = ($(nominees) as any).sort(function (a, b) {
            var contentA = parseInt($(a).attr('data-order'));
            var contentB = parseInt($(b).attr('data-order'));
            return (contentA < contentB) ? -1 : (contentA > contentB) ? 1 : 0;
        });

        topArea.append(nominees);
    }

    // Reset Votes
    resetButton.on('click', function () {
        moveNomineesBack(true);
        unlockVotes();

        // Briefly fade the cards out and back in, so the reset is noticeable
        const voteAreas = topArea.add(bottomArea);
        voteAreas.attr('data-flash', '');
        setTimeout(function () {
            voteAreas.removeAttr('data-flash');
        }, 200);
    });

    function markCurrentAwardVoted() {
        $('[data-js="award-link"]').filter(`[data-award="${currentAward}"]`).attr('data-voted', '');
    }

    // Submit Votes
    submitButton.on('click', function () {
        if (!votesChanged) {
            return;
        }

        lockVotes();

        var preferences = [null];

        bottomArea.find('[data-js="nominee"]').each(function (index) {
            preferences[index + 1] = $(this).attr('data-nominee');
        });

        lastVotes = preferences;

        if (lootboxTest) {
          markCurrentAwardVoted();
        } else {
          $.post(postURL, {preferences: preferences}, function (data) {
            if (data.error) {
              alert("An error occurred:\n" + data.error + "\nYour vote has not been saved.");
            } else {
              markCurrentAwardVoted();
            }
          }, 'json');
        }

        openLootboxRewards(false);
    });

    if (lootboxTest) {
      const lootboxEditor = $('[data-js="lootbox-editor"]');

      $('[data-js="lootbox-editor-opacity"]').on('change', function () {
        lootboxEditor.css('opacity', $(this).val());
      });

      // Drag the editor around by its header.
      const editorHandle = lootboxEditor.find('[data-js="lootbox-editor-handle"]')[0];
      editorHandle?.addEventListener('pointerdown', function (event: PointerEvent) {
        const editor = lootboxEditor[0];
        const offsetX = event.clientX - editor.offsetLeft;
        const offsetY = event.clientY - editor.offsetTop;

        const move = (moveEvent: PointerEvent) => {
          editor.style.left = `${moveEvent.clientX - offsetX}px`;
          editor.style.top = `${moveEvent.clientY - offsetY}px`;
        };
        const stop = () => {
          editorHandle.removeEventListener('pointermove', move);
          editorHandle.removeEventListener('pointerup', stop);
          editorHandle.removeEventListener('pointercancel', stop);
        };

        editorHandle.setPointerCapture(event.pointerId);
        editorHandle.addEventListener('pointermove', move);
        editorHandle.addEventListener('pointerup', stop);
        editorHandle.addEventListener('pointercancel', stop);
      });

      $('[data-js="lootbox-css-toggle"]').on('change', function () {
          if (!$(this).is(':checked')) {
              resetCSS();
          } else {
              activateCss(lootboxTestSlug);
          }
      });

      let currentlySubmitting = false;

      $('[data-js="lootbox-editor-form"]').on('submit', function (event) {
        event.preventDefault();

        if (currentlySubmitting) {
          return;
        }
        currentlySubmitting = true;

        // Show the "please wait" message and disable the submit button
        lootboxEditor.find("button[type=submit]").prop("disabled", true);
        // $("#dialog-edit-error").parent().slideUp()

        var formData = new FormData(this);
        $.ajax({
          url: lootboxItemUpdateUrl,
          type: 'POST',
          data: formData,
          contentType: false,
          processData: false
        }).done(function (response) {
          if (response.success) {
            $('[data-js="lootbox-editor-saved"]').prop('hidden', false).stop(true, true).show().fadeOut(5000);
          } else {
            alert('Error: ' + response.error);
          }
        }, "json").always(() => {
          lootboxEditor.find("button[type=submit]").prop("disabled", false);
          currentlySubmitting = false;
        });
      })

      document.addEventListener('keydown', function (e) {
        if (e.code === 'Escape') {
          if (e.target instanceof HTMLElement) {
            e.target.blur();
            return;
          }
        }

        if ((e.target instanceof HTMLInputElement || e.target instanceof HTMLTextAreaElement || $(e.target).attr('role') === 'textbox') && !e.ctrlKey) {
          return;
        }

        // Toggle buddie
        if (e.code === 'KeyB') {
          if ($('[data-js="reward-buddie"]').attr('src')) {
            resetBuddie();
          } else {
            activateBuddie(lootboxTestSlug);
          }
        }

        // Toggle music
        if (e.code === 'KeyM') {
          if (music && !music.paused) {
            resetMusic();
          } else if (rewards[lootboxTestSlug].music) {
            activateMusic(lootboxTestSlug);
          }
          return;
        }

        // Toggle CSS
        if (e.code === 'KeyC') {
          if ($('html').attr('data-css')) {
            resetCSS();
          } else {
            activateCss(lootboxTestSlug);
          }
          return;
        }

        // Toggle editor
        if (e.code === 'KeyE') {
            lootboxEditor.prop('hidden', !lootboxEditor.prop('hidden'));
            return;
        }

        // Reset all
        if (e.code === 'KeyR') {
          resetRewards();
          lootboxEditor
              .prop('hidden', false)
              .css('opacity', 1)
              .css('left', '5px')
              .css('top', '5px');
          return;
        }
      }, false);
    }

    // prompt user if they leave without saving
    {
        window.addEventListener('beforeunload', (e: BeforeUnloadEvent) => {
            if(votesChanged){
                e.preventDefault();
                e.returnValue = '';
            }
        });

        // The leave modal is only rendered while voting is open.
        // A native <dialog>: Esc closes it and keyboard focus stays inside while it's open.
        const leaveModal = document.querySelector<HTMLDialogElement>('[data-js="leave-modal"]');
        const continueEl = leaveModal?.querySelector('[data-js="leave-continue"]') as HTMLButtonElement;
        const cancelEl = leaveModal?.querySelector('[data-js="leave-cancel"]') as HTMLButtonElement;

        if (leaveModal) {
            cancelEl.onclick = () => leaveModal.close();

            // Clicking the backdrop closes it too. Backdrop clicks target the dialog itself, outside its box.
            leaveModal.addEventListener('click', (e: MouseEvent) => {
                if (e.target !== leaveModal) return;
                const box = leaveModal.getBoundingClientRect();
                const inside = e.clientX >= box.left && e.clientX <= box.right && e.clientY >= box.top && e.clientY <= box.bottom;
                if (!inside) leaveModal.close();
            });

            // The user chose to leave anyway: follow the link they clicked
            continueEl.onclick = () => {
                const href = leaveModal.dataset.href;
                if (href) {
                    votesChanged = false;
                    window.location.href = href;
                } else {
                    leaveModal.close();
                }
            };
        }

        // intercept page leaves via anchor tags, show confirmation modal
        document.addEventListener('click', (e: MouseEvent) => {
            if(!leaveModal) return;
            if(!votesChanged) return;

            // show leave modal for a link, or for the previous/next award buttons
            const nav = (e.target as Element).closest<HTMLElement>('a[href], [data-js="award-nav"]');
            const href = nav instanceof HTMLAnchorElement ? nav.href : nav?.dataset.href;
            if (href) {
                leaveModal.dataset.href = href;
                leaveModal.showModal();
                e.preventDefault();
            }
        });
    }

    // Previous/next award buttons. Registered after the check above, which cancels the click when votes are unsent.
    document.addEventListener('click', (e: MouseEvent) => {
        const button = (e.target as Element).closest<HTMLButtonElement>('[data-js="award-nav"]');
        if (button && !e.defaultPrevented) {
            window.location.href = button.dataset.href;
        }
    });

    // Local test panel (components/voting/test-panel.blade.php): opens elements that are normally hidden.
    $('[data-js="test-open"]').on('click', function () {
        switch ($(this).attr('data-test')) {
            case 'loot':
                openLootboxRewards(true, true);
                break;
            case 'leave': {
                const leaveModal = document.querySelector<HTMLDialogElement>('[data-js="leave-modal"]');
                // No link to follow, so Leave just closes it like Cancel
                delete leaveModal.dataset.href;
                leaveModal.showModal();
                break;
            }
            case 'cheat':
                $('[data-js="cheat-code-section"]').prop('hidden', false)[0].scrollIntoView({ block: 'center' });
                break;
            case 'buddie': {
                // Falls back to any reward's image when none is flagged as a buddie.
                const buddie = Object.values(rewards).find(reward => reward.buddie) ?? Object.values(rewards)[0];
                if (buddie) {
                    activateBuddie(buddie.slug);
                }
                break;
            }
            case 'mute':
                $('[data-js="mute-music"]').prop('hidden', false)[0].scrollIntoView({ block: 'center' });
                break;
        }
    });
});
