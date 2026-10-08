document.addEventListener('DOMContentLoaded', function () {
    var toggles = document.querySelectorAll('.wmh-ability-toggle');
    var enabledStat = document.getElementById('stats-enabled-count');
    var writeStat = document.getElementById('stats-write-count');
    var toggleAllLinks = document.querySelectorAll('.wmh-toggle-all');
    var cardHeaders = document.querySelectorAll('.wmh-card-header');

    // Accordion toggle click listener
    cardHeaders.forEach(function (header) {
        header.addEventListener('click', function (e) {
            // If clicking toggle link or pill badge, ignore card collapse
            if (e.target.closest('.wmh-toggle-all') || e.target.closest('.wmh-pill-badge')) {
                return;
            }
            var card = this.closest('.wmh-card');
            card.classList.toggle('wmh-collapsed');
        });
    });

    // Dynamic stats updating function
    function updateStats() {
        var totalEnabled = 0;
        var totalWrite = 0;
        toggles.forEach(function (t) {
            if (t.checked) {
                totalEnabled++;
                if (t.dataset.access === 'write') {
                    totalWrite++;
                }
            }
        });
        if (enabledStat) enabledStat.textContent = totalEnabled;
        if (writeStat) writeStat.textContent = totalWrite;

        // Update badge counts for each group
        var groups = {};
        toggles.forEach(function (t) {
            var groupName = t.dataset.group;
            if (!groups[groupName]) {
                groups[groupName] = { enabled: 0, total: 0 };
            }
            groups[groupName].total++;
            if (t.checked) {
                groups[groupName].enabled++;
            }
        });

        for (var groupName in groups) {
            var badge = document.getElementById('badge-' + groupName);
            if (badge) {
                badge.textContent = groups[groupName].enabled + ' / ' + groups[groupName].total;
            }
        }
    }

    // Toggle switches listeners
    toggles.forEach(function (toggle) {
        toggle.addEventListener('change', function () {
            // Warning prompt for enabling write abilities
            if (this.dataset.access === 'write' && this.checked) {
                var confirmWrite = confirm("⚠️ Warning: Enabling write capabilities allows AI agents to alter content on your site. Are you sure you want to enable this?");
                if (!confirmWrite) {
                    this.checked = false;
                    updateStats();
                    return;
                }
            }
            updateStats();
        });
    });

    // Toggle All functionality
    toggleAllLinks.forEach(function (link) {
        link.addEventListener('click', function (e) {
            e.preventDefault();
            var groupName = this.dataset.target;
            var groupToggles = document.querySelectorAll('.wmh-ability-toggle[data-group="' + groupName + '"]');

            // Determine if all are checked
            var allChecked = true;
            groupToggles.forEach(function (t) {
                if (!t.checked) {
                    allChecked = false;
                }
            });

            var targetChecked = !allChecked;

            // Handle warning once for the group if turning on write abilities
            if (targetChecked) {
                var hasWrite = false;
                groupToggles.forEach(function (t) {
                    if (t.dataset.access === 'write') hasWrite = true;
                });
                if (hasWrite) {
                    var confirmWrite = confirm("⚠️ Warning: Enabling write capabilities allows AI agents to alter content on your site. Are you sure you want to enable this?");
                    if (!confirmWrite) return;
                }
            }

            groupToggles.forEach(function (t) {
                t.checked = targetChecked;
            });

            updateStats();
        });
    });
});
