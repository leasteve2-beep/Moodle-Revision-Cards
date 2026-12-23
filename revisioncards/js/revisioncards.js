/**
 * Revision cards: equal-height answer cards on every quiz page, plus automatic
 * checking and automatic advance on the quiz attempt page.
 *
 * Injected inline by local_revisioncards\hook_callbacks. The configuration
 * placeholder below is replaced by a JSON object before output.
 *
 * Auto-check target: .im-controls button[type="submit"] (the immediate feedback
 * Check button). Auto-advance target: .mod_quiz-next-nav (core quiz navigation).
 *
 * Rules (same as local_kahootquiz, which is proven on this platform):
 *  - radio questions (single answer multiple choice, true/false): checked shortly
 *    after the first selection.
 *  - checkbox questions: checked once the number of ticked options equals the
 *    number of correct answers (if known). If the student ticks MORE than that,
 *    the Check button is revealed so they cannot get stuck. If the count is
 *    unknown, nothing is automated for that question.
 *  - auto-advance: only on the page load that directly follows a check
 *    (remembered in sessionStorage), never merely because a question is already
 *    answered, so going back to an earlier card does not bounce forward again.
 */
(function () {
    'use strict';

    var cfg = __REVISIONCARDS_CONFIG__;
    var KEY = 'local_revisioncards_justchecked';

    function store(op, val) {
        try {
            if (op === 'set') {
                window.sessionStorage.setItem(KEY, val);
                return null;
            }
            if (op === 'clear') {
                window.sessionStorage.removeItem(KEY);
                return null;
            }
            return window.sessionStorage.getItem(KEY);
        } catch (e) {
            return null;
        }
    }

    function lookupRequired(que) {
        if (Object.prototype.hasOwnProperty.call(cfg.required, que.id)) {
            return cfg.required[que.id];
        }
        // Fallback: match on the trailing slot number if the usage id differs.
        var slot = que.id.split('-').pop();
        var found = 0;
        Object.keys(cfg.required).forEach(function (k) {
            if (k.split('-').pop() === slot) {
                found = cfg.required[k];
            }
        });
        return found;
    }

    function checkButton(que) {
        return que.querySelector('.im-controls button[type="submit"]:not([disabled])');
    }

    /**
     * Makes every answer card in a question the same height.
     *
     * The cards are already the same width (two equal columns) and have the A6
     * aspect ratio, so they only differ when one has more text than fits. The
     * tallest natural height is measured and applied to all of them through the
     * --rc-card-h custom property (used as min-height in the CSS). Re-measured
     * when the width changes, when images or fonts finish loading, and shortly
     * after load (for filters such as maths that render late).
     */
    function equalHeights(que) {
        var answer = que.querySelector('.answer');
        if (!answer) {
            return;
        }
        var lastwidth = -1;

        var apply = function (force) {
            var width = answer.clientWidth;
            if (!force && width === lastwidth) {
                return; // Our own height change also triggers the observer.
            }
            lastwidth = width;
            var cards = answer.querySelectorAll('[data-region="answer-label"], label');
            if (cards.length < 2) {
                return;
            }
            // Back to natural size. "auto" (not 0) keeps the ratio box growing to
            // fit its text, which is what makes a long answer measure taller.
            answer.style.setProperty('--rc-card-h', 'auto');
            var tallest = 0;
            cards.forEach(function (card) {
                tallest = Math.max(tallest, card.offsetHeight);
            });
            answer.style.setProperty('--rc-card-h', tallest + 'px');
        };

        apply(true);

        if (window.ResizeObserver) {
            new ResizeObserver(function () {
                apply(false);
            }).observe(answer);
        } else {
            window.addEventListener('resize', function () {
                apply(false);
            });
        }
        answer.querySelectorAll('img').forEach(function (img) {
            if (!img.complete) {
                img.addEventListener('load', function () {
                    apply(true);
                });
            }
        });
        if (document.fonts && document.fonts.ready) {
            document.fonts.ready.then(function () {
                apply(true);
            });
        }
        window.addEventListener('load', function () {
            apply(true);
        });
        setTimeout(function () {
            apply(true);
        }, 600);
    }

    function setup(que) {
        var answer = que.querySelector('.answer');
        if (!answer) {
            return;
        }

        var inputs = answer.querySelectorAll('input[type="radio"], input[type="checkbox"]');
        if (!inputs.length) {
            return;
        }
        var ismulti = inputs[0].type === 'checkbox';

        // Mark the selected card (CSS also uses :checked; this is for rows the
        // markup does not let CSS reach).
        var sync = function () {
            answer.querySelectorAll(':scope > div[class^="r"]').forEach(function (row) {
                var input = row.querySelector('input[type="radio"], input[type="checkbox"]');
                row.classList.toggle('rc-selected', Boolean(input && input.checked));
            });
        };
        sync();
        answer.addEventListener('change', sync);

        var btn = checkButton(que);
        if (!btn) {
            return; // Already checked, or a review page: nothing to automate.
        }

        // Remember that a check happened (manual or automatic) so the next page
        // load knows to advance.
        btn.addEventListener('click', function () {
            store('set', que.id);
        });

        var required = ismulti ? lookupRequired(que) : 1;

        if (ismulti && required > 0) {
            var hint = document.createElement('p');
            hint.className = 'rc-hint';
            hint.textContent = required === 1 ? cfg.hintone : cfg.hintmany.replace('{n}', required);
            answer.parentNode.insertBefore(hint, answer);
        }

        if (required < 1) {
            return; // Unknown: leave the Check button in place.
        }

        que.classList.add('rc-auto'); // CSS hides this question's Check button.

        var timer = null;
        answer.addEventListener('change', function () {
            if (timer) {
                clearTimeout(timer);
                timer = null;
            }
            var count = answer.querySelectorAll('input:checked').length;
            que.classList.toggle('rc-show-check', count > required);
            if (count === required) {
                timer = setTimeout(function () {
                    btn.click();
                }, ismulti ? cfg.multidelay : cfg.singledelay);
            }
        });
    }

    function run() {
        document.body.classList.add('revisioncards-mode');

        var ques = document.querySelectorAll('.que.multichoice, .que.truefalse');
        ques.forEach(equalHeights); // Every quiz page: attempt, review, summary.

        if (!cfg.isattempt) {
            return; // Auto-check and auto-advance are attempt page only.
        }

        var flagged = store('get');
        store('clear');

        ques.forEach(setup);

        if (flagged) {
            var que = document.getElementById(flagged);
            if (que && !checkButton(que)) {
                var nextbtn = document.querySelector('.mod_quiz-next-nav');
                if (nextbtn) {
                    setTimeout(function () {
                        nextbtn.click();
                    }, cfg.nextdelay);
                }
            }
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', run);
    } else {
        run();
    }
})();
