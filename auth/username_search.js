function setupUsernameSearch(inputId, suggestionsId, buttonId, options = {}) {
    const input = document.getElementById(inputId);
    const suggestions = document.getElementById(suggestionsId);
    const goBtn = buttonId ? document.getElementById(buttonId) : null;
    const role = options.role || null;
    const onSelect = options.onSelect || function(username) {};

    if (!input || !suggestions) return;

    input.addEventListener('input', function () {
        const query = input.value.trim();
        if (!query) {
            suggestions.style.display = 'none';
            suggestions.innerHTML = '';
            return;
        }
        let url = 'search_usernames.php?q=' + encodeURIComponent(query);
        if (role) url += '&role=' + encodeURIComponent(role);
        fetch(url)
            .then(res => res.json())
            .then(data => {
                suggestions.innerHTML = '';
                if (data.length === 0) {
                    suggestions.style.display = 'none';
                    return;
                }
                data.forEach(username => {
                    const div = document.createElement('div');
                    div.textContent = username;
                    div.style.cursor = 'pointer';
                    div.onclick = () => {
                        input.value = username;
                        suggestions.style.display = 'none';
                        onSelect(username);
                    };
                    suggestions.appendChild(div);
                });
                suggestions.style.display = 'block';
            });
    });

    document.addEventListener('click', function (e) {
        if (!suggestions.contains(e.target) && e.target !== input) {
            suggestions.style.display = 'none';
        }
    });

    if (goBtn) {
        goBtn.onclick = function () {
            const username = input.value.trim();
            if (!username) return;
            let url = 'search_usernames.php?q=' + encodeURIComponent(username);
            if (role) url += '&role=' + encodeURIComponent(role);
            fetch(url)
                .then(res => res.json())
                .then(data => {
                    if (data.includes(username)) {
                        window.location.href = 'profile.php?username=' + encodeURIComponent(username);
                    } else {
                        alert('User not found.');
                    }
                });
        };

        input.addEventListener('keydown', function (e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                goBtn.click();
            }
        });
    }
}


