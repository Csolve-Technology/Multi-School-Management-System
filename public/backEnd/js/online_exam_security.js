(function (window, document) {
    var config = window.onlineExamSecurity;
    if (!config || !config.enabled) {
        return;
    }

    var leaveSent = false;
    var focusTimer = null;
    var lastClientEventAt = 0;
    var examOpen = true;
    var monitorReady = false;
    var pendingRedirect = null;

    function csrfToken() {
        var meta = document.querySelector('meta[name="csrf-token"]');
        return meta ? meta.getAttribute('content') : '';
    }

    function post(url, payload, useBeacon) {
        var body = new URLSearchParams();
        Object.keys(payload).forEach(function (key) {
            body.append(key, payload[key]);
        });
        body.append('_token', csrfToken());

        if (useBeacon && navigator.sendBeacon) {
            navigator.sendBeacon(url, body);
            return Promise.resolve(null);
        }

        return fetch(url, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': csrfToken(),
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            body: body,
            credentials: 'same-origin'
        }).then(function (response) {
            return response.json().catch(function () {
                return null;
            });
        }).catch(function () {
            return null;
        });
    }

    function basePayload() {
        return {
            online_exam_id: config.examId,
            attempt_token: config.attemptToken
        };
    }

    function setExamInputsDisabled(disabled) {
        var form = document.getElementById('online_take_exam');
        if (!form) {
            return;
        }
        form.querySelectorAll('input, textarea, button, select').forEach(function (field) {
            field.disabled = disabled;
        });
    }

    function showWarning(result) {
        var modal = document.getElementById('online-exam-warning-modal');
        var eventText = document.getElementById('online-exam-warning-event');
        var remainingText = document.getElementById('online-exam-warning-remaining');
        var button = document.getElementById('online-exam-warning-continue');
        if (!modal || !eventText || !remainingText || !button) {
            return;
        }

        var eventType = result.event_type || '';
        eventText.textContent = (config.messages.events && config.messages.events[eventType]) || config.messages.violationRecorded;

        if (result.limit_reached) {
            remainingText.textContent = result.action === 'lock' ? config.messages.locked : config.messages.submitted;
            button.textContent = config.messages.leaveExam;
            pendingRedirect = result.redirect || null;
            examOpen = false;
        } else {
            remainingText.textContent = (config.messages.remaining || '').replace(':count', String(result.remaining));
            button.textContent = config.messages.continueExam;
            pendingRedirect = null;
        }

        modal.hidden = false;
    }

    function markLeft() {
        if (!examOpen || leaveSent) {
            return;
        }
        leaveSent = true;
        post(config.leaveUrl, basePayload(), true);
    }

    function report(eventType, details) {
        if (!examOpen || !monitorReady) {
            return;
        }
        var now = Date.now();
        if (now - lastClientEventAt < 2000) {
            leaveSent = false;
            return;
        }
        lastClientEventAt = now;
        leaveSent = false;

        var payload = basePayload();
        payload.event_type = eventType;
        if (details) {
            payload.details = details;
        }

        post(config.violationUrl, payload, false).then(function (result) {
            if (result && result.expired && result.redirect) {
                examOpen = false;
                window.location.href = result.redirect;
                return;
            }
            if (!result || !result.counted) {
                return;
            }
            var counter = document.getElementById('online-exam-violation-count');
            if (counter) {
                counter.textContent = String(result.violation_count);
            }
            showWarning(result);
        });
    }

    function isAnswerField(element) {
        if (!element) {
            return false;
        }
        var tag = (element.tagName || '').toLowerCase();
        if (tag === 'textarea') {
            return true;
        }
        if (tag === 'input') {
            var type = (element.getAttribute('type') || 'text').toLowerCase();
            return ['text', 'search', 'password', 'email', 'number', 'tel', 'url'].indexOf(type) !== -1;
        }
        return !!element.isContentEditable;
    }

    function eventTarget(event) {
        return event.target && event.target.nodeType === 1 ? event.target : null;
    }

    document.body.classList.add('online-exam-secure');
    setExamInputsDisabled(true);

    var continueButton = document.getElementById('online-exam-warning-continue');
    if (continueButton) {
        continueButton.addEventListener('click', function () {
            var modal = document.getElementById('online-exam-warning-modal');
            if (modal) {
                modal.hidden = true;
            }
            if (pendingRedirect) {
                window.location.href = pendingRedirect;
            }
        });
    }

    document.addEventListener('visibilitychange', function () {
        if (!config.countTab) {
            return;
        }
        if (document.hidden) {
            markLeft();
            return;
        }
        report('tab_hidden', 'Returned after the exam tab was hidden');
    });

    window.addEventListener('blur', function () {
        if (!config.countFocus) {
            return;
        }
        window.clearTimeout(focusTimer);
        focusTimer = window.setTimeout(function () {
            if (!document.hasFocus()) {
                markLeft();
            }
        }, Math.max(0, config.graceSeconds) * 1000);
    });

    window.addEventListener('focus', function () {
        window.clearTimeout(focusTimer);
        if (!config.countFocus || document.hidden) {
            return;
        }
        if (leaveSent) {
            report('focus_lost', 'Returned after leaving the exam window');
        }
    });

    window.addEventListener('pagehide', markLeft);
    window.addEventListener('beforeunload', function (event) {
        if (!examOpen) {
            return;
        }
        markLeft();
        event.preventDefault();
        event.returnValue = config.messages.leaveWarning;
        return config.messages.leaveWarning;
    });

    var examForm = document.getElementById('online_take_exam');
    if (examForm) {
        examForm.addEventListener('submit', function (event) {
            if (!monitorReady) {
                event.preventDefault();
                return;
            }
            examOpen = false;
        });
    }

    if (config.blockClipboard) {
        ['copy', 'cut', 'paste'].forEach(function (eventName) {
            document.addEventListener(eventName, function (event) {
                event.preventDefault();
                if (config.countCopy) {
                    report(eventName, 'Blocked ' + eventName + ' on the exam page');
                }
            });
        });
        document.addEventListener('contextmenu', function (event) {
            event.preventDefault();
            if (config.countCopy) {
                report('context_menu', 'Blocked right-click on the exam page');
            }
        });
        document.addEventListener('dragstart', function (event) {
            event.preventDefault();
        });
    }

    if (config.blockSelection) {
        document.addEventListener('selectstart', function (event) {
            if (!isAnswerField(eventTarget(event))) {
                event.preventDefault();
            }
        });
        document.body.classList.add('online-exam-no-select');
    }

    window.setInterval(function () {
        if (!examOpen || !monitorReady || document.hidden) {
            return;
        }
        post(config.heartbeatUrl, basePayload(), false).then(function (result) {
            if (result && result.expired && result.redirect) {
                examOpen = false;
                window.location.href = result.redirect;
            }
        });
    }, 10000);

    post(config.readyUrl, basePayload(), false).then(function (result) {
        if (!result || !result.ok) {
            if (window.toastr) {
                window.toastr.error(config.messages.monitorRequired);
            }
            return;
        }
        monitorReady = true;
        setExamInputsDisabled(false);
        if (config.resumeWarning) {
            showWarning(config.resumeWarning);
        }
    });
})(window, document);
