{{--
A component for form error list.

Each validation error is shown directly below the field it belongs to.
Errors that cannot be matched to a visible field (or when JavaScript is off)
stay in the summary alert at the top.
--}}
@if ($errors->count()>0)
    <div class="alert alert-danger alert-dismissible" id="form-error-summary">
        <button type="button" class="close" data-dismiss="alert" aria-hidden="true">×</button>
        <h5><i class="icon fas fa-exclamation-circle"></i> Error!</h5>
        <ul>
            @foreach($errors->getMessages() as $field => $messages)
                @foreach($messages as $message)
                    <li data-error-field="{{ $field }}">{{ $message }}</li>
                @endforeach
            @endforeach
        </ul>
    </div>

    <script>
        (function () {
            // Laravel key "a.b.0" -> candidate input names "a[b][0]", "a[b][]", "a"
            function candidateNames(key) {
                var parts = key.split('.');
                var bracket = parts[0] + parts.slice(1).map(function (p) { return '[' + p + ']'; }).join('');
                var names = [key, bracket];
                if (parts.length > 1 && /^\d+$/.test(parts[parts.length - 1])) {
                    var base = parts.slice(0, -1);
                    names.push(base[0] + base.slice(1).map(function (p) { return '[' + p + ']'; }).join('') + '[]');
                }
                return names;
            }

            function findField(key) {
                var names = candidateNames(key);
                for (var i = 0; i < names.length; i++) {
                    var all = document.querySelectorAll('[name="' + names[i].replace(/"/g, '\\"') + '"]');
                    // Prefer fields inside a POST form (skip filter/search forms with the same names)
                    for (var j = 0; j < all.length; j++) {
                        var form = all[j].form;
                        if (form && (form.getAttribute('method') || '').toLowerCase() === 'post' && all[j].type !== 'hidden') {
                            return { el: all[j], group: all };
                        }
                    }
                    for (var k = 0; k < all.length; k++) {
                        if (all[k].type !== 'hidden') return { el: all[k], group: all };
                    }
                }
                var byId = document.getElementById(key);
                return byId ? { el: byId, group: [byId] } : null;
            }

            // The element after which the message should be inserted
            function anchorFor(found) {
                var el = found.el;
                if (el.type === 'radio' || el.type === 'checkbox') {
                    var last = found.group[found.group.length - 1];
                    return last.closest('.form-check, .custom-control, label') || last;
                }
                var inputGroup = el.closest('.input-group');
                if (inputGroup) return inputGroup;
                var next = el.nextElementSibling;
                if (next && next.classList.contains('select2-container')) return next;
                return el;
            }

            function isVisible(el) {
                return !!(el.offsetWidth || el.offsetHeight || el.getClientRects().length);
            }

            function placeErrors() {
                var summary = document.getElementById('form-error-summary');
                if (!summary) return;
                var items = summary.querySelectorAll('li[data-error-field]');
                var remaining = 0;

                items.forEach(function (li) {
                    var found = findField(li.getAttribute('data-error-field'));
                    var anchor = found && anchorFor(found);
                    if (!anchor || !isVisible(anchor)) {
                        remaining++;
                        return;
                    }
                    found.el.classList.add('is-invalid');

                    var msg = document.createElement('div');
                    msg.className = 'invalid-feedback d-block field-error-message';
                    msg.textContent = li.textContent;
                    anchor.parentNode.insertBefore(msg, anchor.nextSibling);
                    li.parentNode.removeChild(li);

                    // Clear the error state once the user edits the field
                    var clear = function () {
                        found.el.classList.remove('is-invalid');
                        if (msg.parentNode) msg.parentNode.removeChild(msg);
                    };
                    found.el.addEventListener('input', clear, { once: true });
                    found.el.addEventListener('change', clear, { once: true });
                });

                // Keep the element (pages check for it), just hide it when every error is inline
                if (remaining === 0) summary.style.display = 'none';
            }

            // Run after page scripts have shown/hidden dependent sections and initialised select2
            window.addEventListener('load', function () { setTimeout(placeErrors, 0); });
        })();
    </script>
@endif