// Main JavaScript file for Camino al Reino
let lives = 3;
let correctAnswers = 0;
let gameOver = false;
let gameOverMessage = 'Te quedaste sin vidas. Inténtalo de nuevo.';

function updateLivesDisplay() {
    const livesContainer = document.getElementById('lives');
    livesContainer.innerHTML = '❤️'.repeat(lives);
}

function animateLifeLoss() {
    const hearts = document.querySelectorAll('.heart');
    hearts[lives].classList.add('broken');
    setTimeout(() => {
        hearts[lives].classList.remove('broken');
    }, 1000);
}

function checkGameOver() {
    if (lives <= 0) {
        gameOver = true;
        showGameOverScreen();
    }
}

function showGameOverScreen() {
    document.getElementById('game-over').style.display = 'block';
    document.getElementById('game-over-message').innerText = gameOverMessage;
}

function handleAnswer(isCorrect) {
    if (isCorrect) {
        correctAnswers++;
    } else {
        lives--;
        animateLifeLoss();
        updateLivesDisplay();
        checkGameOver();
    }
}
