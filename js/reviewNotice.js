/**
 * Global Weather Pro - review notice enhancement.
 *
 * The notice works without this file: every action is a plain link to the
 * nonce-protected handlers in global-weather-pro.php. When JavaScript is on,
 * this upgrades those links to background requests so the admin page does not
 * reload, announces the result to screen readers via wp.a11y.speak(), and
 * collapses the card.
 */
;(function () {
  const notice = document.getElementById("gwpro-review-notice")
  const config = window.gwproReviewNotice
  if (!notice || !config) return

  const reduceMotion = window.matchMedia("(prefers-reduced-motion: reduce)").matches

  /* ---------- Legacy animated WebP (conditions with no video or still) ---------- */

  // Browsers cannot pause an animated image, so pausing paints the current
  // frame to a canvas and swaps that in. Starts paused for reduced motion.
  ;(function initAnimatedHero() {
    const img = notice.querySelector("img.gwpro-rn__icon")
    if (!img) return

    const animatedSrc = img.currentSrc || img.src
    const button = document.createElement("button")
    button.type = "button"
    button.className = "gwpro-rn__motion"
    button.setAttribute("aria-pressed", "false")
    button.setAttribute("aria-label", (config.i18n && config.i18n.pauseVideo) || "Pause weather animation")
    button.innerHTML =
      '<svg class="gwpro-icon-pause" viewBox="0 0 24 24" width="12" height="12" aria-hidden="true" focusable="false"><path fill="currentColor" d="M7 5h3.5v14H7zM13.5 5H17v14h-3.5z"/></svg>' +
      '<svg class="gwpro-icon-play" viewBox="0 0 24 24" width="12" height="12" aria-hidden="true" focusable="false"><path fill="currentColor" d="M8 5v14l11-7z"/></svg>'

    const setPaused = (paused) => {
      if (paused) {
        try {
          const canvas = document.createElement("canvas")
          canvas.width = img.naturalWidth
          canvas.height = img.naturalHeight
          canvas.getContext("2d").drawImage(img, 0, 0)
          img.src = canvas.toDataURL("image/png")
        } catch (error) {
          button.remove() // cross-origin (CDN) image: cannot be frozen
          return
        }
      } else {
        img.src = animatedSrc
      }
      button.setAttribute("aria-pressed", String(paused))
    }

    const ready = () => {
      img.insertAdjacentElement("afterend", button)
      if (reduceMotion) setPaused(true)
    }

    button.addEventListener("click", () => setPaused(button.getAttribute("aria-pressed") !== "true"))
    if (img.complete && img.naturalWidth) ready()
    else img.addEventListener("load", ready, { once: true })
  })()

  /* ---------- Condition video ---------- */

  // The video is decorative and only starts from here, so with JavaScript
  // off or reduced motion requested, the still image behind it is shown.
  // Once it plays, a pause/play button is added (WCAG 2.2.2).
  ;(function startHeroVideo() {
    const video = notice.querySelector("video.gwpro-rn__video")
    if (!video || reduceMotion || typeof video.play !== "function") return

    video.muted = true
    const attempt = video.play()
    if (!attempt || typeof attempt.then !== "function") return

    attempt
      .then(() => {
        const button = document.createElement("button")
        button.type = "button"
        button.className = "gwpro-rn__motion"
        button.setAttribute("aria-pressed", "false")
        button.setAttribute("aria-label", (config.i18n && config.i18n.pauseVideo) || "Pause weather animation")
        button.innerHTML =
          '<svg class="gwpro-icon-pause" viewBox="0 0 24 24" width="12" height="12" aria-hidden="true" focusable="false"><path fill="currentColor" d="M7 5h3.5v14H7zM13.5 5H17v14h-3.5z"/></svg>' +
          '<svg class="gwpro-icon-play" viewBox="0 0 24 24" width="12" height="12" aria-hidden="true" focusable="false"><path fill="currentColor" d="M8 5v14l11-7z"/></svg>'
        button.addEventListener("click", () => {
          const paused = button.getAttribute("aria-pressed") !== "true"
          button.setAttribute("aria-pressed", String(paused))
          if (paused) {
            video.pause()
          } else {
            video.play().catch(() => {})
          }
        })
        video.insertAdjacentElement("afterend", button)
      })
      .catch(() => {
        // Autoplay refused or file missing: the still image stays.
      })
  })()

  function speak(message) {
    if (message && window.wp && wp.a11y && typeof wp.a11y.speak === "function") {
      wp.a11y.speak(message, "polite")
    }
  }

  function removeNotice() {
    // Hand focus to something sensible so keyboard users are not dropped at
    // the top of the document when the focused button disappears.
    const fallbackFocus = document.querySelector("#wpbody-content h1, #wpbody-content .wrap") || document.body
    if (notice.contains(document.activeElement)) {
      if (!fallbackFocus.hasAttribute("tabindex")) fallbackFocus.setAttribute("tabindex", "-1")
      fallbackFocus.focus({ preventScroll: true })
    }

    if (reduceMotion) {
      notice.remove()
      return
    }
    notice.classList.add("is-leaving")
    notice.addEventListener("animationend", () => notice.remove(), { once: true })
    // Safety net in case animationend never fires.
    setTimeout(() => notice.remove(), 600)
  }

  function send(choice) {
    const body = new URLSearchParams({
      action: "gwpro_review_notice",
      nonce: config.nonce,
      choice,
    })
    return fetch(config.ajaxUrl, {
      method: "POST",
      credentials: "same-origin",
      headers: { "Content-Type": "application/x-www-form-urlencoded; charset=UTF-8" },
      body,
    }).then((response) => {
      if (!response.ok) throw new Error(`HTTP ${response.status}`)
      return response.json()
    })
  }

  const messages = {
    review: config.i18n.thanks,
    later: config.i18n.later,
    done: config.i18n.done,
    dismiss: config.i18n.dismissed,
  }

  notice.addEventListener("click", (event) => {
    const link = event.target.closest("[data-gwpro-choice]")
    if (!link) return

    const choice = link.getAttribute("data-gwpro-choice")

    // "Leave a review" keeps its default behaviour (open WordPress.org in a
    // new tab); the dismissal just happens in the background alongside it.
    // The other actions stay on this page instead of following the link.
    if (choice !== "review") event.preventDefault()

    send(choice)
      .then(() => {
        speak(messages[choice])
        removeNotice()
      })
      .catch(() => {
        // If the background request fails, fall back to the plain link so the
        // choice is still saved.
        if (choice !== "review") window.location.href = link.href
      })
  })
})()
