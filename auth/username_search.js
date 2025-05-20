document.addEventListener('DOMContentLoaded', function () {
    const input = document.getElementById('username_search');
    const suggestions = document.getElementById('username_suggestions');
    const goBtn = document.getElementById('go_to_profile');

    input.addEventListener('input', function () {
        const query = input.value.trim();
        if (!query) {
            suggestions.style.display = 'none';
            suggestions.innerHTML = '';
            return;
        }
        fetch('search_usernames.php?q=' + encodeURIComponent(query))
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

    goBtn.onclick = function () {
        const username = input.value.trim();
        if (!username) return;
        fetch('search_usernames.php?q=' + encodeURIComponent(username))
            .then(res => res.json())
            .then(data => {
                if (data.includes(username)) {
                    window.location.href = 'profile.php?username=' + encodeURIComponent(username);
                } else {
                    alert('User not found.');
                }
            });
    };

    // Allow pressing Enter to trigger the search
    input.addEventListener('keydown', function (e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            goBtn.click();
        }
    });
});