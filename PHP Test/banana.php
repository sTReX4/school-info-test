
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Banana Lovers</title>
    <style>


        .banana-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            padding: 20px;
            max-width: 1000px;
            margin: 0 auto;
        }

        .banana-grid img {
            width: 100%;
            height: 200px;
            object-fit: cover;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            transition: transform 0.3s;
        }

        .banana-grid img:hover {
            transform: scale(1.05);
        }
    </style>
</head>
<body>
    <header>
        <h1>Welcome to Banana Lovers!</h1>
    </header>
    
    <div class="banana-grid">
        <img src="https://upload.wikimedia.org/wikipedia/commons/8/8a/Banana-Single.jpg" alt="Single Banana">
        <img src="https://upload.wikimedia.org/wikipedia/commons/1/1c/Bananas_white.jpg" alt="Bunch of Bananas">
        <img src="https://upload.wikimedia.org/wikipedia/commons/e/eb/Bananas_white_background.jpg" alt="Fresh Bananas">
        <img src="https://upload.wikimedia.org/wikipedia/commons/c/cc/Ripe_and_unripe_bananas.jpg" alt="Ripe and Unripe Bananas">
        <img src="https://upload.wikimedia.org/wikipedia/commons/8/8d/Banana-trees.jpg" alt="Banana Trees">
        <img src="https://upload.wikimedia.org/wikipedia/commons/6/69/Banana_leaf.jpg" alt="Banana Leaf">
        <img src="https://upload.wikimedia.org/wikipedia/commons/b/bd/Banana_Flower.jpg" alt="Banana Flower">
        <img src="https://upload.wikimedia.org/wikipedia/commons/4/4c/Bananas.jpg" alt="Yellow Bananas">
        <img src="https://upload.wikimedia.org/wikipedia/commons/a/af/Banana_plantation.jpg" alt="Banana Plantation">
        <img src="https://upload.wikimedia.org/wikipedia/commons/2/2c/Banana_close_up.jpg" alt="Banana Close Up">
    </div>

    <div class="content">
        <h2>Why Bananas?</h2>
        <ul>
            <li>Rich in potassium and vitamins</li>
            <li>Great for smoothies and snacks</li>
            <li>Easy to peel and eat</li>
            <li>Perfect for baking banana bread</li>
        </ul>
        <p>Bananas are one of the world's most popular fruits. Whether you like them fresh, baked, or blended, there's always a way to enjoy a banana!</p>
    </div>
</body>
</html>