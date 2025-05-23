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
            e.preventDefault();
            
            // Create FormData object
            const formData = new FormData(form);
            
            // Send the form data
            fetch('process_service.php', {
                method: 'POST',
                body: formData
            })
            .then(response => {
                if (response.redirected) {
                    // If the response is a redirect, follow it
                    window.location.href = response.url;
                } else {
                    // Otherwise, get the text response
                    return response.text();
                }
            })
            .then(data => {
                if (data) {
                    // If we got text data, check if it contains success message
                    if (data.includes('success=service_created') || data.includes('success=service_updated')) {
                        window.location.reload();
                    } else {
                        alert('Error processing service. Please try again.');
                    }
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error processing service. Please try again.');
            });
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
            if (username && !mentionedUsernames.has(username)) {
                addMusicianToList(username);
                musicianSearch.value = '';
            }
        }
    }

    function addMusicianToList(username) {
        const li = document.createElement('li');
        li.textContent = username;
        
        const removeBtn = document.createElement('button');
        removeBtn.textContent = '×';
        removeBtn.onclick = function() {
            mentionedUsernames.delete(username);
            li.remove();
            updateMentionedUsers();
        }
        
        li.appendChild(removeBtn);
        musicianList.appendChild(li);
        mentionedUsernames.add(username);
        updateMentionedUsers();
    }

    function updateMentionedUsers() {
        mentionedUsers.value = Array.from(mentionedUsernames).join(',');
    }
}); 