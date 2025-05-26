
const searchArtistINput = document.querySelector('#search-artist-input')
const artistList = document.querySelector('#artists ul')

async function searchArtist() {
    const response = await fetch('../api/search_artist.php?search=' + encodeURIComponent(this.value))
    const artists = await response.json()

    clearArtists()
    for (const artist of artists) insertArtist(artist)
}

function insertArtist(artist) {
    const li = document.createElement('li')
    const article = document.createElement('article')
    const a = document.createElement('a')

    const img = document.createElement('img')
    const text = document.createTextNode(artist.name)

    a.setAttribute('href', `view_artist.php?id=${artist.id}`)

    img.setAttribute('src', `https://picsum.photos/200?artist=${artist.id}`)
    img.setAttribute('width', 200)
    img.setAttribute('height', 200)

    li.appendChild(article)
    article.appendChild(a)
    a.appendChild(img)
    a.appendChild(text)

    artistList.appendChild(li)
}

function clearArtists() {
    artistList.innerHTML = ''
}

searchArtistINput.addEventListener('input', searchArtist)