/**
 * Revision cards: progress bar, automatic checking and automatic advance on the
 * quiz attempt page.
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
     * Adds a "Card 3 of 10" progress bar above the card (attempt page only).
     *
     * The current card is the number core shows in the question's info panel;
     * the total is the number of buttons in the quiz navigation block. If either
     * cannot be found, the bar is simply not added.
     */
    function addProgress() {
        var first = document.querySelector('.que.multichoice, .que.truefalse');
        if (!first || document.querySelector('.rc-progress')) {
            return;
        }
        var qno = first.querySelector('.info .qno');
        var current = qno ? parseInt(qno.textContent, 10) : NaN;
        var total = document.querySelectorAll('#mod_quiz_navblock .qnbutton, .qn_buttons .qnbutton').length;
        if (!current || !total || current > total) {
            return;
        }

        var label = cfg.progresslabel.replace('{current}', current).replace('{total}', total);
        var bar = document.createElement('div');
        bar.className = 'rc-progress';
        bar.innerHTML = '<span class="rc-progress-label"></span>' +
            '<div class="rc-progress-track" role="progressbar" aria-valuemin="0" aria-valuemax="' + total +
            '" aria-valuenow="' + current + '"><div class="rc-progress-fill"></div></div>';
        bar.querySelector('.rc-progress-label').textContent = label;
        bar.querySelector('.rc-progress-track').setAttribute('aria-label', label);
        bar.querySelector('.rc-progress-fill').style.width = Math.round((current / total) * 100) + '%';
        first.parentNode.insertBefore(bar, first);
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

        if (!cfg.isattempt) {
            return; // Progress, auto-check and auto-advance: attempt page only.
        }

        var ques = document.querySelectorAll('.que.multichoice, .que.truefalse');
        addProgress();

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
