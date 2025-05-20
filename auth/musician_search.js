document.addEventListener('DOMContentLoaded', function () {
    const searchInput = document.getElementById('musician_search');
    const addBtn = document.getElementById('add_musician_btn');
    const musicianList = document.getElementById('musician_list');
    const mentionedUsersInput = document.getElementById('mentioned_users');

    let mentionedUsernames = Array.isArray(window.initialMentionedUsernames) ? window.initialMentionedUsernames : [];

    function renderList() {
        musicianList.innerHTML = '';
        mentionedUsernames.forEach(username => {
            const li = document.createElement('li');
            li.textContent = username + ' ';
            const removeBtn = document.createElement('button');
            removeBtn.type = 'button';
            removeBtn.textContent = 'Remove';
            removeBtn.onclick = () => {
                mentionedUsernames = mentionedUsernames.filter(u => u !== username);
                updateHiddenInput();
                renderList();
            };
            li.appendChild(removeBtn);
            musicianList.appendChild(li);
        });
    }

    function updateHiddenInput() {
        mentionedUsersInput.value = mentionedUsernames.join(',');
    }

    addBtn.onclick = function () {
        const username = searchInput.value.trim();
        if (!username || mentionedUsernames.includes(username)) return;
        fetch('search_musician.php?username=' + encodeURIComponent(username))
            .then(res => res.json())
            .then(data => {
                if (data.valid) {
                    mentionedUsernames.push(username);
                    updateHiddenInput();
                    renderList();
                    searchInput.value = '';
                } else {
                    alert('No musician found with that username.');
                }
            });
    };

    renderList();
});