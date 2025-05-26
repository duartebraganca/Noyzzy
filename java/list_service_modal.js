// Initialize everything when DOM is loaded
document.addEventListener('DOMContentLoaded', function() {
    // Get the modal elements
    const modal = document.getElementById("listServiceModal");
    const span = modal.querySelector(".close");
    const listServiceBtn = document.getElementById("listServiceBtn");
    const form = document.getElementById("listServiceForm");

    // Open modal when clicking the list service button
    if (listServiceBtn) {
        listServiceBtn.onclick = function() {
            const serviceId = this.getAttribute('data-service-id');
            if (serviceId) {
                // If serviceId exists, we're editing
                loadServiceData(serviceId);
            }
            modal.style.display = "block";
        }
    }

    // Close the modal when clicking the X
    if (span) {
        span.onclick = function() {
            modal.style.display = "none";
        }
    }

    // Close modal when clicking outside
    window.onclick = function(event) {
        if (event.target == modal) {
            modal.style.display = "none";
        }
    }

    // Load service data into the form
    function loadServiceData(serviceId) {
        fetch(`get_service.php?id=${serviceId}`)
            .then(response => response.json())
            .then(data => {
                document.getElementById('service_id').value = data.id;
                document.getElementById('title').value = data.title;
                document.getElementById('description').value = data.description;
                document.getElementById('genre').value = data.genre_id;
                document.getElementById('price_per_hour').value = data.price_per_hour;
                document.getElementById('min_duration').value = data.min_duration_minutes;
                document.getElementById('max_duration').value = data.max_duration_minutes;
                
                // Clear and repopulate musician list
                const musicianList = document.getElementById('musician_list');
                musicianList.innerHTML = '';
                mentionedUsernames.clear();
                
                data.musicians.forEach(musician => {
                    addMusicianToList(musician.username);
                });
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error loading service data. Please try again.');
            });
    }

    // Handle form submission
    if (form) {
        form.onsubmit = function(e) {
            // Don't prevent default form submission
            // Just update the mentioned users before submitting
            updateMentionedUsers();
        }
    }

    // Initialize musician search functionality
    const musicianSearch = document.getElementById('musician_search');
    const addMusicianBtn = document.getElementById('add_musician_btn');
    const musicianList = document.getElementById('musician_list');
    const mentionedUsers = document.getElementById('mentioned_users');
    let mentionedUsernames = new Set();

    // Add initial mentioned users
    if (window.initialMentionedUsernames) {
        window.initialMentionedUsernames.forEach(username => {
            addMusicianToList(username);
        });
    }

    if (addMusicianBtn) {
        addMusicianBtn.onclick = function() {
            const username = musicianSearch.value.trim();
            if (!username || mentionedUsernames.has(username)) return;
            // Validate via backend
            fetch('search_musician.php?username=' + encodeURIComponent(username))
                .then(res => res.json())
                .then(data => {
                    if (data.valid) {
                        addMusicianToList(username);
                        musicianSearch.value = '';
                    } else {
                        alert('No musician found with that username.');
                    }
                });
        }
    }

    function addMusicianToList(username) {
        const li = document.createElement('li');
        li.textContent = username + ' ';
        li.className = ''; // Let the form CSS style it

        const removeBtn = document.createElement('button');
        removeBtn.textContent = '×';
        removeBtn.type = 'button';
        removeBtn.style.marginLeft = '8px';
        removeBtn.onclick = function() {
            mentionedUsernames.delete(username);
            li.remove();
            updateMentionedUsers();
        };

        li.appendChild(removeBtn);
        musicianList.appendChild(li);
        mentionedUsernames.add(username);
        updateMentionedUsers();
    }

    function updateMentionedUsers() {
        mentionedUsers.value = Array.from(mentionedUsernames).join(',');
    }
});