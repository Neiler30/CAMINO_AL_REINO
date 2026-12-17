const audioAssetRoot = new URL('../sonidos/', document.currentScript.src);

const audio = {
    music: {
        fondo: new Audio(new URL('fondo.mp3', audioAssetRoot).href),
        nivel_genesis: new Audio(new URL('nivel_genesis.mp3', audioAssetRoot).href)
    },
    sound: {
        bien: new Audio(new URL('bien.mp3', audioAssetRoot).href),
        error: new Audio(new URL('error.mp3', audioAssetRoot).href)
    },
    isMusicEnabled: localStorage.getItem('musicEnabled') !== 'false',
    isSoundEnabled: localStorage.getItem('soundEnabled') !== 'false',

    playMusic: function(track) {
        if (this.isMusicEnabled && this.music[track]) {
            this.stopMusic();
            this.music[track].loop = true;
            this.music[track].play().catch(() => {});
        }
    },

    stopMusic: function() {
        for (let key in this.music) {
            this.music[key].pause();
            this.music[key].currentTime = 0;
        }
    },

    playSound: function(sound) {
        if (this.isSoundEnabled && this.sound[sound]) {
            this.sound[sound].play().catch(() => {});
        }
    },

    updateMusicState: function(isEnabled) {
        this.isMusicEnabled = isEnabled;
        if (!isEnabled) {
            this.stopMusic();
        }
    },

    updateSoundState: function(isEnabled) {
        this.isSoundEnabled = isEnabled;
    }
};

Object.values(audio.music).concat(Object.values(audio.sound)).forEach(track => { track.preload = 'none'; });

window.addEventListener('load', () => {
    if (document.getElementById('campaign-opening')||document.querySelector('.pg-stage')) return;
    if (/\/(?:jugar|game\.php)$/.test(window.location.pathname)) {
        audio.playMusic('nivel_genesis');
    } else {
        audio.playMusic('fondo');
    }
});

function updateMusicState(isEnabled) {
    audio.updateMusicState(isEnabled);
}

function updateSoundState(isEnabled) {
    audio.updateSoundState(isEnabled);
}
