/**
 * 1xGames 21 Game Engine & Gameplay Logic
 */

var Game = {
  bal: 1000.00,
  bet: 20,
  currentBet: 20,
  state: 'idle', // 'idle', 'dealing', 'play', 'dealer', 'over'
  deck: [],
  dealerHand: [],
  playerHand: [],
  wins: 0,
  losses: 0,
  draws: 0,
  autoPlay: false,
  sound: true,
  isDemo: true,

  ranks: ['6', '7', '8', '9', '10', 'J', 'Q', 'K', 'A'],
  suits: ['D', 'S', 'H', 'C'],

  rankMap: {
    '6': { val: 6, col: 0 },
    '7': { val: 7, col: 1 },
    '8': { val: 8, col: 2 },
    '9': { val: 9, col: 3 },
    '10': { val: 10, col: 4 },
    'J': { val: 2, col: 5 },
    'Q': { val: 3, col: 6 },
    'K': { val: 4, col: 7 },
    'A': { val: 11, col: 8 }
  },

  suitMap: {
    'S': 0,
    'H': 1,
    'C': 2,
    'D': 3
  },

  init: function() {
    window.Game = this;
    if (typeof Engine !== 'undefined') {
      Engine.init();
    }

    var userBal = (typeof window.USER_BALANCE !== 'undefined') ? parseFloat(window.USER_BALANCE) : 0;
    var isAuth = (typeof window.IS_AUTH !== 'undefined') ? !!window.IS_AUTH : false;

    // Default to Demo Mode if user has zero balance or is not logged in
    if (!isAuth || userBal <= 0) {
      this.isDemo = true;
      this.bal = 1000.00;
    } else {
      this.isDemo = false;
      this.bal = userBal;
    }

    this.bindEvents();
    this.updateUI();
    this.updateDemoBadge();
    this.setMode('bet');
    this.fetchState();
  },

  updateDemoBadge: function() {
    var $badge = $('#demo-mode-badge');
    if (!$badge.length) return;

    if (this.isDemo) {
      $badge.html('<span class="yellow-dot" style="background:#22c55e;box-shadow:0 0 8px #22c55e;display:inline-block;width:8px;height:8px;border-radius:50%;margin-right:4px;"></span> DEMO MODE <span class="arrow-up" style="margin-left:4px;">︽</span>');
      $badge.attr('title', 'Demo Mode Active (Free Play). Tap to reset demo balance or switch mode.');
      $badge.css({
        'background': '#153a5e',
        'border': '1px solid #22c55e',
        'color': '#8faec9',
        'cursor': 'pointer'
      });
    } else {
      $badge.html('<span class="yellow-dot" style="background:#eab308;box-shadow:0 0 8px #eab308;display:inline-block;width:8px;height:8px;border-radius:50%;margin-right:4px;"></span> REAL MONEY <span class="arrow-up" style="margin-left:4px;">︽</span>');
      $badge.attr('title', 'Real Money Mode Active. Tap to switch to Demo Mode.');
      $badge.css({
        'background': 'linear-gradient(90deg, #064e3b 0%, #022c22 100%)',
        'border': '1px solid #059669',
        'color': '#6ee7b7',
        'cursor': 'pointer'
      });
    }
  },

  toggleDemo: function() {
    if (this.state !== 'idle' && this.state !== 'over') {
      this.showToast('Please wait until the current round finishes.');
      return;
    }

    var userBal = (typeof window.USER_BALANCE !== 'undefined') ? parseFloat(window.USER_BALANCE) : 0;
    var isAuth = (typeof window.IS_AUTH !== 'undefined') ? !!window.IS_AUTH : false;

    if (this.isDemo) {
      // Trying to switch from Demo to Real Money
      if (!isAuth) {
        this.showToast('Please log in to play with Real Money.');
        return;
      }
      if (userBal <= 0) {
        this.bal = 1000.00;
        this.updateUI();
        this.updateDemoBadge();
        this.showToast('Demo balance reset to 1,000.00 BDT!');
        return;
      }
      this.isDemo = false;
      this.bal = userBal;
      this.showToast('Switched to REAL MONEY mode');
    } else {
      // Switching to Demo
      this.isDemo = true;
      this.bal = 1000.00;
      this.showToast('Switched to DEMO MODE (1,000 BDT)');
    }

    this.updateDemoBadge();
    this.updateUI();
  },

  showToast: function(msg) {
    var $toast = $('#game-toast-msg');
    if (!$toast.length) {
      $toast = $('<div id="game-toast-msg" style="position:fixed;top:70px;left:50%;transform:translateX(-50%);background:rgba(10,25,47,0.95);border:1px solid #00f2e2;color:#fff;padding:8px 18px;border-radius:20px;font-size:12px;font-weight:700;z-index:999999;box-shadow:0 4px 15px rgba(0,242,226,0.3);transition:all 0.3s;pointer-events:none;"></div>');
      $('body').append($toast);
    }
    $toast.text(msg).stop(true, true).fadeIn(200).delay(2500).fadeOut(400);
  },

  bindEvents: function() {
    var self = this;

    // Click anywhere to init audio context
    $(document).one('click touchstart', function() {
      if (typeof SoundFX !== 'undefined') SoundFX.init();
    });

    // Demo Mode badge click handler
    $('#demo-mode-badge').off('click').on('click', function(e) {
      e.preventDefault();
      e.stopPropagation();
      self.toggleDemo();
    });

    // Main action button (PLACE A BET / HIT)
    $('#main-action-btn').off('click').on('click', function() {
      if (self.state === 'idle') {
        self.startRound();
      } else if (self.state === 'play') {
        self.hit();
      }
    });

    // Sub action button (AUTOPLAY / STAND)
    $('#sub-action-btn').off('click').on('click', function() {
      if (self.state === 'play') {
        self.stand();
      } else if (self.state === 'idle') {
        self.autoPlay = !self.autoPlay;
        $(this).find('.sub-btn-text').text(self.autoPlay ? 'STOP AUTO' : 'AUTOPLAY');
        if (self.autoPlay) {
          self.startRound();
        }
      }
    });

    // Bet preset chips
    $('.preset-chip-btn').off('click').on('click', function() {
      if (self.state === 'idle') {
        var v = parseInt($(this).attr('data-val'), 10);
        self.bet = v;
        if (typeof SoundFX !== 'undefined') SoundFX.playChip();
        self.updateUI();
      }
    });

    // Clear bet button
    $('#bet-clear-btn').off('click').on('click', function() {
      if (self.state === 'idle') {
        self.bet = 20;
        if (typeof SoundFX !== 'undefined') SoundFX.playChip();
        self.updateUI();
      }
    });

    // Sound toggle button
    $('#btn-sound').off('click').on('click', function() {
      self.sound = !self.sound;
      if (typeof SoundFX !== 'undefined') SoundFX.enabled = self.sound;
      $(this).text(self.sound ? '🔊' : '🔇');
    });

    // Help modal toggle
    $('#btn-help').off('click').on('click', function() {
      alert("RULES OF 21 (BLACKJACK):\n• Get closer to 21 than Dealer without going over.\n• 6-10: Face value\n• J, Q, K: 2, 3, 4 points\n• Ace: 11 points (or 1 if over 21)\n• Two Aces on initial deal = Golden 21 instant win!\n• Dealer stands on 17 or more.");
    });
  },

  createCardElem: function(card) {
    var col = this.rankMap[card.rank] ? this.rankMap[card.rank].col : 0;
    var row = this.suitMap[card.suit] !== undefined ? this.suitMap[card.suit] : 0;

    var posX = -(col * 92); // 92px width per card
    var posY = -(row * 137); // 137px height per card

    var $card = $('<div class="playing-card card-item"></div>');
    $card.attr('data-rank', card.rank).attr('data-suit', card.suit);
    $card.css({
      '--col': col,
      '--row': row,
      'background-position': posX + 'px ' + posY + 'px'
    });

    return $card;
  },

  currentBetId: null,
  remainingDeck: [],

  fetchState: function() {
    var self = this;
    $.getJSON('/games/card-games-21/state', function(res) {
      if (res && res.success) {
        if (!self.isDemo && res.user_balance !== null && typeof res.user_balance === 'number') {
          self.bal = res.user_balance;
        }
        self.updateUI();
      }
    });
  },

  calcScore: function(hand) {
    if (!hand || hand.length === 0) return 0;

    // Special rule: Golden Point (Two Aces = 21)
    if (hand.length === 2 && hand[0].rank === 'A' && hand[1].rank === 'A') {
      return 21;
    }

    var total = 0;
    var aces = 0;

    hand.forEach(function(c) {
      if (c.rank === 'A') {
        aces++;
        total += 11;
      } else if (Game.rankMap[c.rank]) {
        total += Game.rankMap[c.rank].val;
      }
    });

    while (total > 21 && aces > 0) {
      total -= 10;
      aces--;
    }

    return total;
  },

  updateUI: function() {
    $('#bet-val-text').text(this.bet);
    $('#stat-wins').text(this.wins);
    $('#stat-losses').text(this.losses);
    $('#stat-draws').text(this.draws);

    $('#dealer-score').text(this.calcScore(this.dealerHand));
    $('#player-score').text(this.calcScore(this.playerHand));
  },

  setMode: function(mode) {
    var $main = $('#main-action-btn');
    var $sub = $('#sub-action-btn');

    if (mode === 'bet') {
      $main.removeClass('hit-mode').addClass('bet-mode').prop('disabled', false);
      $main.find('.main-btn-text').text('PLACE A BET');
      $sub.removeClass('stand-mode').addClass('autoplay-mode').prop('disabled', false);
      $sub.find('.sub-btn-text').text(this.autoPlay ? 'STOP AUTO' : 'AUTOPLAY');
      $('.preset-chip-btn, #bet-clear-btn').prop('disabled', false);
      $('#top-banner-pill').text('PLACE A BET');
      $('#result-banner-overlay').addClass('hidden');
    } else if (mode === 'play') {
      $main.removeClass('bet-mode').addClass('hit-mode').prop('disabled', false);
      $main.find('.main-btn-text').text('HIT');
      $sub.removeClass('autoplay-mode').addClass('stand-mode').prop('disabled', false);
      $sub.find('.sub-btn-text').text('STAND');
      $('.preset-chip-btn, #bet-clear-btn').prop('disabled', true);
      $('#top-banner-pill').text('CHOOSE WHAT YOU WANT TO DO');
    }
  },

  startRound: function() {
    if (this.state !== 'idle') return;

    var self = this;
    if (self.isDemo) {
      if (self.bal < self.bet) {
        self.bal = 1000.00;
        self.showToast('Demo balance topped up to 1,000.00 BDT!');
      }
    } else {
      if (self.bal < self.bet) {
        self.showToast('Insufficient balance. Switched to Demo Mode!');
        self.toggleDemo();
        return;
      }
    }

    this.state = 'dealing';
    this.currentBet = this.bet;
    var isDemo = self.isDemo;

    $('#main-action-btn, #sub-action-btn').prop('disabled', true);
    $('#dealer-cards, #player-cards').empty();
    $('#result-banner-overlay').addClass('hidden');

    $.ajax({
      url: '/games/card-games-21/deal',
      method: 'POST',
      headers: {
        'X-CSRF-TOKEN': window.CSRF_TOKEN || $('meta[name="csrf-token"]').attr('content')
      },
      data: {
        amount: self.bet,
        is_demo: isDemo ? 1 : 0
      },
      success: function(res) {
        if (!res || !res.success) {
          alert(res?.error || 'Deal failed. Please try again.');
          self.state = 'idle';
          self.setMode('bet');
          return;
        }

        if (self.isDemo) {
          self.bal = Math.max(0, self.bal - self.bet);
        } else if (res.new_balance !== undefined) {
          self.bal = res.new_balance;
          if (typeof window.updateHeaderBalance === 'function') {
            window.updateHeaderBalance(res.new_balance);
          }
        }
        self.updateUI();

        self.currentBetId = res.bet_id;
        self.remainingDeck = res.remaining_deck || [];
        self.dealerHand = [];
        self.playerHand = [];

        var pCards = (res.player_cards || []).map(function(id) {
          return { rank: id.slice(0, -1), suit: id.slice(-1), id: id };
        });
        var dCards = (res.dealer_cards || []).map(function(id) {
          return { rank: id.slice(0, -1), suit: id.slice(-1), id: id };
        });

        // Animated dealing sequence
        var dealSeq = [
          { target: 'player', card: pCards[0], delay: 100 },
          { target: 'dealer', card: dCards[0], delay: 400 },
          { target: 'player', card: pCards[1], delay: 700 }
        ];

        dealSeq.forEach(function(step) {
          setTimeout(function() {
            if (step.target === 'player' && step.card) {
              self.playerHand.push(step.card);
              var $c = self.createCardElem(step.card);
              $('#player-cards').append($c);
            } else if (step.target === 'dealer' && step.card) {
              self.dealerHand.push(step.card);
              var $c = self.createCardElem(step.card);
              $('#dealer-cards').append($c);
            }
            if (typeof SoundFX !== 'undefined') SoundFX.playCard();
            self.updateUI();
          }, step.delay);
        });

        setTimeout(function() {
          if (res.status === 'won') {
            self.finishRound('win', res.message || 'Golden 21! Instant Win');
          } else {
            self.state = 'play';
            self.setMode('play');
            if (self.autoPlay) {
              self.autoStep();
            }
          }
        }, 1100);
      },
      error: function(xhr) {
        var err = xhr.responseJSON?.error || xhr.responseJSON?.message || 'Error dealing cards.';
        alert(err);
        self.state = 'idle';
        self.setMode('bet');
      }
    });
  },

  hit: function() {
    if (this.state !== 'play') return;

    var self = this;
    var isDemo = self.isDemo;
    $('#main-action-btn, #sub-action-btn').prop('disabled', true);

    var playerCardIds = this.playerHand.map(function(c) { return c.id; });
    var dealerCardIds = this.dealerHand.map(function(c) { return c.id; });

    $.ajax({
      url: '/games/card-games-21/hit',
      method: 'POST',
      headers: {
        'X-CSRF-TOKEN': window.CSRF_TOKEN || $('meta[name="csrf-token"]').attr('content')
      },
      data: {
        bet_id: self.currentBetId,
        is_demo: isDemo ? 1 : 0,
        amount: self.bet,
        player_cards: playerCardIds,
        dealer_cards: dealerCardIds,
        remaining_deck: self.remainingDeck
      },
      success: function(res) {
        if (!res || !res.success) {
          alert(res?.error || 'Hit failed.');
          $('#main-action-btn, #sub-action-btn').prop('disabled', false);
          return;
        }

        var newCardId = res.new_card;
        if (newCardId) {
          var cardObj = { rank: newCardId.slice(0, -1), suit: newCardId.slice(-1), id: newCardId };
          self.playerHand.push(cardObj);
          var $c = self.createCardElem(cardObj);
          $('#player-cards').append($c);
          if (typeof SoundFX !== 'undefined') SoundFX.playCard();
        }
        self.remainingDeck = res.remaining_deck || self.remainingDeck;
        self.updateUI();

        if (res.status === 'busted') {
          self.finishRound('lose', res.message || 'BUST - YOU LOSE');
        } else if (res.status === 'won') {
          self.finishRound('win', res.message || 'YOU WIN!');
        } else {
          $('#main-action-btn, #sub-action-btn').prop('disabled', false);
          if (self.autoPlay) {
            self.autoStep();
          }
        }
      },
      error: function(xhr) {
        var err = xhr.responseJSON?.error || xhr.responseJSON?.message || 'Error on hit.';
        alert(err);
        $('#main-action-btn, #sub-action-btn').prop('disabled', false);
      }
    });
  },

  autoStep: function() {
    var self = this;
    setTimeout(function() {
      if (self.state !== 'play') return;
      var pScore = self.calcScore(self.playerHand);
      if (pScore < 17) {
        self.hit();
      } else {
        self.stand();
      }
    }, 600);
  },

  stand: function() {
    if (this.state !== 'play') return;

    var self = this;
    this.state = 'dealer';
    $('#main-action-btn, #sub-action-btn').prop('disabled', true);
    var isDemo = self.isDemo;

    var playerCardIds = this.playerHand.map(function(c) { return c.id; });
    var dealerCardIds = this.dealerHand.map(function(c) { return c.id; });

    $.ajax({
      url: '/games/card-games-21/stand',
      method: 'POST',
      headers: {
        'X-CSRF-TOKEN': window.CSRF_TOKEN || $('meta[name="csrf-token"]').attr('content')
      },
      data: {
        bet_id: self.currentBetId,
        is_demo: isDemo ? 1 : 0,
        amount: self.bet,
        player_cards: playerCardIds,
        dealer_cards: dealerCardIds,
        remaining_deck: self.remainingDeck
      },
      success: function(res) {
        if (!res || !res.success) {
          alert(res?.error || 'Stand failed.');
          return;
        }

        // Animate dealer cards draw if any new cards were dealt
        var finalDealerCards = (res.dealer_cards || []).map(function(id) {
          return { rank: id.slice(0, -1), suit: id.slice(-1), id: id };
        });

        var startIndex = self.dealerHand.length;
        if (startIndex < finalDealerCards.length) {
          var stepDelay = 0;
          for (var i = startIndex; i < finalDealerCards.length; i++) {
            (function(card, delay) {
              setTimeout(function() {
                self.dealerHand.push(card);
                var $c = self.createCardElem(card);
                $('#dealer-cards').append($c);
                if (typeof SoundFX !== 'undefined') SoundFX.playCard();
                self.updateUI();
              }, delay);
            })(finalDealerCards[i], stepDelay);
            stepDelay += 600;
          }

          setTimeout(function() {
            self.finishRound(res.status, res.message);
          }, stepDelay + 300);
        } else {
          self.finishRound(res.status, res.message);
        }
      },
      error: function(xhr) {
        var err = xhr.responseJSON?.error || xhr.responseJSON?.message || 'Error on stand.';
        alert(err);
      }
    });
  },

  finishRound: function(result, subText) {
    this.state = 'over';
    var self = this;
    var $overlay = $('#result-banner-overlay');
    var $bg = $('#result-banner-bg');
    var $title = $('#result-main-title');
    var $sub = $('#result-sub-title');

    $bg.removeClass('lose win draw');

    if (result === 'win' || result === 'won') {
      this.wins++;
      $bg.addClass('win');
      $title.text('YOU WIN!');
      $sub.text(subText || 'Congratulations!');
      if (typeof SoundFX !== 'undefined') SoundFX.playWin();

      if (self.isDemo) {
        var winAmt = Math.round((self.currentBet || self.bet || 20) * 2 * 100) / 100;
        self.bal += winAmt;
      }
      if (typeof window.triggerWinCelebration === 'function') {
        window.triggerWinCelebration({
          amount: (self.currentBet || 20) * 2,
          multiplier: 2.0,
          title: '21 BLACKJACK WIN!'
        });
      }
    } else if (result === 'lose' || result === 'lost' || result === 'busted') {
      this.losses++;
      $bg.addClass('lose');
      $title.text('BETTER LUCK NEXT TIME');
      $sub.text(subText || 'Dealer has more points');
      if (typeof SoundFX !== 'undefined') SoundFX.playLose();
    } else {
      this.draws++;
      $bg.addClass('draw');
      $title.text('DRAW');
      $sub.text(subText || 'Stake Returned');
      if (self.isDemo) {
        self.bal += (self.currentBet || self.bet || 20);
      }
    }

    this.updateUI();
    $overlay.removeClass('hidden');

    $('#top-banner-pill').text('TRY ONE MORE TIME!');

    setTimeout(function() {
      if (self.state === 'over') {
        self.resetToBetMode();
      }
    }, 2200);

    if (!self.isDemo) {
      self.fetchState();
    }
  },

  resetToBetMode: function() {
    this.state = 'idle';
    this.setMode('bet');
    if (this.autoPlay) {
      var self = this;
      setTimeout(function() {
        if (self.autoPlay) self.startRound();
      }, 500);
    }
  }
};

$(function() {
  Game.init();
});
