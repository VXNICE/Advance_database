<?php
session_start();
require_once 'includes/db.php';

if (!isset($_SESSION['user'])) {
    header('Location: login.php');
    exit;
}

$stmt = $pdo->query('SELECT * FROM cities ORDER BY name');
$cities = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Home</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body {
            background: linear-gradient(-45deg, #9b5b5bff, #645e5eff, #5a342aff, #5f2e41ff,  #2c3e50 , #34495e);
            background-size: 400% 400%;
            animation: gradientBG 15s ease infinite;
        }
        @keyframes gradientBG {
            0% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }
    </style>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    animation: {
                        'fade-in': 'fadeIn 0.8s ease-in-out',
                        'slide-up': 'slideUp 0.6s ease-out',
                    },
                    keyframes: {
                        fadeIn: {
                            '0%': { opacity: '0' },
                            '100%': { opacity: '1' },
                        },
                        slideUp: {
                            '0%': { transform: 'translateY(20px)', opacity: '0' },
                            '100%': { transform: 'translateY(0)', opacity: '1' },
                        },
                    },
                },
            },
        }
    </script>
</head>
<body class="min-h-screen p-6">
    <div class="max-w-6xl mx-auto">
        <div class="flex justify-between items-center mb-8">
            <h1 class="text-4xl font-bold text-white animate-fade-in">Welcome, <?=htmlspecialchars($_SESSION['user']['username'])?></h1>
            <form method="post" action="logout.php">
                <button type="submit" class="bg-red-500 hover:bg-red-600 text-white font-semibold py-2 px-4 rounded-lg transition-colors duration-300 shadow-md hover:shadow-lg">Logout</button>
            </form>
        </div>

        <div class="mb-8 animate-slide-up flex flex-col md:flex-row gap-4 items-center">
            <input type="text" id="searchInput" placeholder="Search cities..." class="w-full max-w-md px-4 py-3 bg-white border border-gray-300 rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all duration-300">
            <button id="sortBtn" class="bg-blue-500 hover:bg-blue-600 text-white font-semibold py-2 px-4 rounded-lg transition-colors duration-300 shadow-md hover:shadow-lg">Sort A-Z</button>
            <button id="favoritesToggle" class="bg-red-500 hover:bg-red-600 text-white font-semibold py-2 px-4 rounded-lg transition-colors duration-300 shadow-md hover:shadow-lg">Show Favorites</button>
        </div>

        <div id="city-list" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
            <?php foreach ($cities as $city): ?>
                <div class="city-card bg-white rounded-xl shadow-lg hover:shadow-xl transition-all duration-300 transform hover:-translate-y-1 overflow-hidden animate-slide-up cursor-pointer" data-city-name="<?=htmlspecialchars(strtolower($city['name']))?>" onclick="openModal('<?=htmlspecialchars($city['name'])?>', '<?=htmlspecialchars($city['description'])?>', '<?=htmlspecialchars($city['image_path'])?>', '<?=htmlspecialchars($city['location_link'] ?? '')?>')">
                    <div class="relative h-48 overflow-hidden">
                        <img src="<?=htmlspecialchars($city['image_path'])?>" alt="<?=htmlspecialchars($city['name'])?>" class="w-full h-full object-cover transition-transform duration-300 hover:scale-110">
                        <button class="favorite-btn absolute top-2 right-2 bg-white bg-opacity-80 hover:bg-opacity-100 text-red-500 hover:text-red-600 rounded-full p-2 transition-all duration-300" data-city="<?=htmlspecialchars(strtolower($city['name']))?>">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"></path>
                            </svg>
                        </button>
                    </div>
                    <div class="p-6">
                        <h3 class="text-xl font-semibold text-gray-800 mb-2"><?=htmlspecialchars($city['name'])?></h3>
                        <p class="text-gray-600 text-sm leading-relaxed mb-4"><?=htmlspecialchars($city['description'])?></p>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        
        <div id="cityModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 hidden">
            <div class="bg-white rounded-xl shadow-2xl max-w-md w-full mx-4 max-h-[90vh] overflow-y-auto">
                <div class="p-6">
                    <div class="flex justify-between items-center mb-4">
                        <h2 id="modalTitle" class="text-2xl font-bold text-gray-800"></h2>
                        <button onclick="closeModal()" class="text-gray-500 hover:text-gray-700 text-2xl">&times;</button>
                    </div>
                    <img id="modalImage" src="" alt="" class="w-full h-48 object-cover rounded-lg mb-4">
                    <p id="modalDescription" class="text-gray-600 leading-relaxed"></p>
                </div>
            </div>
        </div>
    </div>

    <script>
        const searchInput = document.getElementById('searchInput');
        const sortBtn = document.getElementById('sortBtn');
        const favoritesToggle = document.getElementById('favoritesToggle');
        const cityList = document.getElementById('city-list');
        const cityCards = document.querySelectorAll('.city-card');
        const favoriteBtns = document.querySelectorAll('.favorite-btn');

        let sortOrder = 'asc';
        let showFavoritesOnly = false;
        let favorites = JSON.parse(localStorage.getItem('favorites')) || [];

       
        favoriteBtns.forEach(btn => {
            const city = btn.getAttribute('data-city');
            if (favorites.includes(city)) {
                btn.classList.add('text-red-600');
                btn.querySelector('svg').classList.add('fill-current');
            }
        });

      
        searchInput.addEventListener('input', function() {
            const searchTerm = this.value.toLowerCase();
            filterAndSortCards(searchTerm);
        });

        sortBtn.addEventListener('click', function() {
            sortOrder = sortOrder === 'asc' ? 'desc' : 'asc';
            this.textContent = sortOrder === 'asc' ? 'Sort A-Z' : 'Sort Z-A';
            filterAndSortCards(searchInput.value.toLowerCase());
        });

   
        favoritesToggle.addEventListener('click', function() {
            showFavoritesOnly = !showFavoritesOnly;
            this.textContent = showFavoritesOnly ? 'Show All' : 'Show Favorites';
            filterAndSortCards(searchInput.value.toLowerCase());
        });

        favoriteBtns.forEach(btn => {
            btn.addEventListener('click', function(e) {
                e.stopPropagation();
                const city = this.getAttribute('data-city');
                const index = favorites.indexOf(city);

                if (index > -1) {
                    favorites.splice(index, 1);
                    this.classList.remove('text-red-600');
                    this.querySelector('svg').classList.remove('fill-current');
                } else {
                    favorites.push(city);
                    this.classList.add('text-red-600');
                    this.querySelector('svg').classList.add('fill-current');
                }

                localStorage.setItem('favorites', JSON.stringify(favorites));
                filterAndSortCards(searchInput.value.toLowerCase());
            });
        });

        function filterAndSortCards(searchTerm) {
            const cardsArray = Array.from(cityCards);

            cardsArray.forEach(card => {
                const cityName = card.querySelector('h3').textContent.toLowerCase();
                const cityDesc = card.querySelector('p').textContent.toLowerCase();
                const city = card.getAttribute('data-city-name');
                const isFavorite = favorites.includes(city);

                const matchesSearch = cityName.includes(searchTerm) || cityDesc.includes(searchTerm);
                const matchesFavorites = !showFavoritesOnly || isFavorite;

                if (matchesSearch && matchesFavorites) {
                    card.style.display = 'block';
                } else {
                    card.style.display = 'none';
                }
            });

        
            const visibleCards = cardsArray.filter(card => card.style.display !== 'none');
            visibleCards.sort((a, b) => {
                const aName = a.querySelector('h3').textContent;
                const bName = b.querySelector('h3').textContent;

                if (sortOrder === 'asc') {
                    return aName.localeCompare(bName);
                } else {
                    return bName.localeCompare(aName);
                }
            });


            visibleCards.forEach(card => cityList.appendChild(card));
        }

        function openModal(name, description, image, locationLink) {
            document.getElementById('modalTitle').textContent = name;
            document.getElementById('modalDescription').textContent = description;
            document.getElementById('modalImage').src = image;

            const modalContent = document.querySelector('#cityModal .p-6');
            const existingButtons = modalContent.querySelector('.modal-buttons');
            if (existingButtons) {
                existingButtons.remove();
            }

            const buttonsDiv = document.createElement('div');
            buttonsDiv.className = 'modal-buttons flex gap-2 mt-4';
            buttonsDiv.innerHTML = `
                ${locationLink ? `<a href="${locationLink}" target="_blank" class="inline-block bg-green-500 hover:bg-green-600 text-white font-semibold py-2 px-4 rounded-lg transition-colors duration-300">View Location</a>` : ''}
            `;
            modalContent.appendChild(buttonsDiv);

            document.getElementById('cityModal').classList.remove('hidden');
        }

        function closeModal() {
            document.getElementById('cityModal').classList.add('hidden');
        }

        document.getElementById('cityModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeModal();
            }
        });
    </script>
</body>
</html>
