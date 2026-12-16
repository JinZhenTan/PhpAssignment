/* Campus Hub: TAR UMT Penang Branch. Shared page behaviour (all members).
 * Author: Ng Shao Kang (Member A), Tan Jin Zhen (Member B), Tang Jun Ping (Member C), Ng Wei Hong (Member D)
 * Details drawers (native <dialog>) and the "..." row menus (<details>). Pages work without it:
 * menus still open, and drawers are extra detail, never the only way to act.
 */
document.addEventListener('click', function (event) {
	var opener = event.target.closest('[data-drawer]');
	if (opener) {
		var drawer = document.getElementById(opener.getAttribute('data-drawer'));
		if (drawer && drawer.showModal) {
			event.preventDefault();
			drawer.showModal();
		}
	}
	if (event.target.closest('[data-close]')) {
		event.target.closest('dialog').close();
	}
	// A click on the dimmed backdrop lands on the dialog itself
	if (event.target.tagName === 'DIALOG') {
		event.target.close();
	}
	document.querySelectorAll('details.row-menu[open]').forEach(function (menu) {
		if (!menu.contains(event.target) || event.target.closest('[data-drawer]')) {
			menu.removeAttribute('open');
		}
	});
});

document.addEventListener('keydown', function (event) {
	if (event.key === 'Escape') {
		document.querySelectorAll('details.row-menu[open]').forEach(function (menu) {
			menu.removeAttribute('open');
			menu.querySelector('summary').focus();
		});
	}
});

// Table boxes scroll sideways and would cut an open menu off, so an open menu is
// placed against the window, below its button (or above it near the bottom).
document.addEventListener('toggle', function (event) {
	var menu = event.target;
	if (!menu.matches || !menu.matches('details.row-menu') || !menu.open) {
		return;
	}
	var list = menu.querySelector('.row-menu-list');
	var button = menu.querySelector('summary').getBoundingClientRect();
	list.style.position = 'fixed';
	list.style.right = Math.max(8, window.innerWidth - button.right) + 'px';
	list.style.top = button.bottom + 4 + 'px';
	var height = list.getBoundingClientRect().height;
	if (button.bottom + 4 + height > window.innerHeight - 8) {
		list.style.top = Math.max(8, button.top - 4 - height) + 'px';
	}
}, true);

// The fixed menu would drift away from its button, so scrolling closes it.
window.addEventListener('scroll', function () {
	document.querySelectorAll('details.row-menu[open]').forEach(function (menu) {
		menu.removeAttribute('open');
	});
}, true);

// Side menu sections remember whether the person folded or opened them.
// A section holding the current page always stays open.
(function () {
	var saved = {};
	try {
		saved = JSON.parse(localStorage.getItem('navSections') || '{}');
	} catch (e) {
		saved = {};
	}
	document.querySelectorAll('details.nav-sec').forEach(function (section) {
		var key = section.getAttribute('data-nav');
		if (key in saved && !section.querySelector('[aria-current]')) {
			section.open = saved[key] === 1;
		}
		section.addEventListener('toggle', function () {
			saved[key] = section.open ? 1 : 0;
			try {
				localStorage.setItem('navSections', JSON.stringify(saved));
			} catch (e) {
				// Private browsing: folding still works, it is just not remembered.
			}
		});
	});
})();

// Fault form: "Already reported here" lists only the faults of the facility picked above it.
(function () {
	var box = document.querySelector('[data-dup-box]');
	var select = box && box.closest('form').querySelector('select[name="facility_id"]');
	if (!select) {
		return;
	}
	function filter() {
		var shown = 0;
		box.querySelectorAll('li[data-facility]').forEach(function (row) {
			var match = row.getAttribute('data-facility') === select.value;
			row.hidden = !match;
			shown += match ? 1 : 0;
		});
		box.hidden = shown === 0;
	}
	select.addEventListener('change', filter);
	filter();
})();

// "Use camera" on the scanner pages: reads a QR pass with the camera, fills the code box and looks it up.
// Uses the browser's own BarcodeDetector (Android Chrome, Mac Chrome and Edge). If js/vendor/jsQR.js is
// present it is used where BarcodeDetector is missing (iPhone Safari, Windows Chrome).
(function () {
	var button = document.querySelector('[data-camera-scan]');
	if (!button) {
		return;
	}
	var form = button.closest('form');
	var input = form.querySelector('[name="code"]');
	var dialog = document.querySelector('.scan-dialog');
	var video = dialog.querySelector('video');
	var msg = dialog.querySelector('.scan-msg');
	var stream = null;
	var timer = null;
	var canvas = document.createElement('canvas');

	function say(text) {
		msg.textContent = text;
	}

	function stop() {
		clearInterval(timer);
		timer = null;
		if (stream) {
			stream.getTracks().forEach(function (t) {
				t.stop();
			});
			stream = null;
		}
		video.srcObject = null;
	}

	function found(code) {
		stop();
		dialog.close();
		input.value = code.trim();
		form.submit();
	}

	function reader() {
		if ('BarcodeDetector' in window) {
			var detector = new window.BarcodeDetector({ formats: ['qr_code'] });
			return function () {
				return detector.detect(video).then(function (codes) {
					return codes.length ? codes[0].rawValue : null;
				});
			};
		}
		if (window.jsQR) {
			return function () {
				var w = video.videoWidth;
				var h = video.videoHeight;
				if (!w) {
					return Promise.resolve(null);
				}
				canvas.width = w;
				canvas.height = h;
				var ctx = canvas.getContext('2d', { willReadFrequently: true });
				ctx.drawImage(video, 0, 0, w, h);
				var hit = window.jsQR(ctx.getImageData(0, 0, w, h).data, w, h);
				return Promise.resolve(hit ? hit.data : null);
			};
		}
		return null;
	}

	var view = dialog.querySelector('.scan-view');

	button.addEventListener('click', function () {
		dialog.showModal();
		view.hidden = true;
		if (!window.isSecureContext || !navigator.mediaDevices) {
			say('The camera only opens on a secure address. Open ' + location.href.replace(/^http:/, 'https:') + ' instead, or type the code.');
			return;
		}
		var read = reader();
		if (!read) {
			say('This browser cannot read QR codes from the camera. Use Chrome on Android, a USB scanner, or type the code under the QR pass.');
			return;
		}
		say('Starting the camera...');
		view.hidden = false;
		navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' }, audio: false }).then(function (s) {
			stream = s;
			video.srcObject = s;
			return video.play();
		}).then(function () {
			say('Hold the QR pass inside the frame.');
			var busy = false;
			timer = setInterval(function () {
				if (busy) {
					return;
				}
				busy = true;
				read().then(function (code) {
					busy = false;
					if (code) {
						found(code);
					}
				}).catch(function () {
					busy = false;
				});
			}, 250);
		}).catch(function (err) {
			stop();
			view.hidden = true;
			say(err && err.name === 'NotAllowedError'
				? 'Camera permission was refused. Allow the camera for this site in the browser settings, then try again.'
				: 'No camera could be opened on this device. Use a USB scanner or type the code.');
		});
	});

	dialog.querySelector('[data-scan-close]').addEventListener('click', function () {
		dialog.close();
	});
	dialog.addEventListener('close', stop);
})();
