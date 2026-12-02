/**
 * Verse of the Day - onboarding notice enhancement.
 *
 * Without JavaScript the notice still works: Dismiss and the close button
 * are plain links to the nonce-protected handler in
 * verse-of-the-day-widget-for-wp.php. With JavaScript on, dismissing happens
 * in the background (no page reload), the result is announced to screen
 * readers, and a Copy button is shown for the shortcode.
 */
;(function () {
  const notice = document.getElementById("votd-onboarding-notice")
  const config = window.votdOnboardingNotice
  if (!notice || !config) return

  const reduceMotion = window.matchMedia("(prefers-reduced-motion: reduce)").matches

  /* ---------- Background video ---------- */

  // The video is decorative and starts only from here, so with JavaScript
  // off, or with reduced motion requested, the still scene is shown. Once it
  // plays, a pause/play button is added (WCAG 2.2.2).
  ;(function startVideo() {
    const video = notice.querySelector(".votd-ob__video")
    if (!video || reduceMotion || typeof video.play !== "function") return

    video.muted = true
    const attempt = video.play()
    if (!attempt || typeof attempt.then !== "function") return

    attempt
      .then(() => {
        const button = document.createElement("button")
        button.type = "button"
        button.className = "votd-ob__motion"
        button.setAttribute("aria-pressed", "false")
        button.setAttribute("aria-label", (config.i18n && config.i18n.pauseVideo) || "Pause background animation")
        button.innerHTML =
          '<svg class="votd-icon-pause" viewBox="0 0 24 24" width="12" height="12" aria-hidden="true" focusable="false"><path fill="currentColor" d="M7 5h3.5v14H7zM13.5 5H17v14h-3.5z"/></svg>' +
          '<svg class="votd-icon-play" viewBox="0 0 24 24" width="12" height="12" aria-hidden="true" focusable="false"><path fill="currentColor" d="M8 5v14l11-7z"/></svg>'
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
        // Autoplay refused or file missing: the still scene stays.
      })
  })()

  function speak(message) {
    if (message && window.wp && wp.a11y && typeof wp.a11y.speak === "function") {
      wp.a11y.speak(message, "polite")
    }
  }

  /* ---------- Dismiss ---------- */

  function removeNotice() {
    // Move focus somewhere sensible before the focused control disappears.
    if (notice.contains(document.activeElement)) {
      const fallback = document.querySelector("#wpbody-content h1, #wpbody-content .wrap") || document.body
      if (!fallback.hasAttribute("tabindex")) fallback.setAttribute("tabindex", "-1")
      fallback.focus({ preventScroll: true })
    }

    if (reduceMotion) {
      notice.remove()
      return
    }
    notice.classList.add("is-leaving")
    notice.addEventListener("animationend", () => notice.remove(), { once: true })
    setTimeout(() => notice.remove(), 600)
  }

  notice.addEventListener("click", (event) => {
    const link = event.target.closest("[data-votd-dismiss]")
    if (!link) return
    event.preventDefault()

    fetch(config.ajaxUrl, {
      method: "POST",
      credentials: "same-origin",
      headers: { "Content-Type": "application/x-www-form-urlencoded; charset=UTF-8" },
      body: new URLSearchParams({ action: "votd_dismiss_onboarding", nonce: config.nonce }),
    })
      .then((response) => {
        if (!response.ok) throw new Error(`HTTP ${response.status}`)
        speak(config.i18n.dismissed)
        removeNotice()
      })
      .catch(() => {
        // Fall back to the plain link so the dismissal is still saved.
        window.location.href = link.href
      })
  })

  /* ---------- Copy shortcode ---------- */

  const copyButton = notice.querySelector("[data-votd-copy]")
  if (copyButton && navigator.clipboard && window.isSecureContext) {
    const label = copyButton.querySelector(".votd-ob__copy-label")
    const original = label ? label.textContent : ""
    let resetTimer

    copyButton.hidden = false
    copyButton.addEventListener("click", () => {
      navigator.clipboard
        .writeText(copyButton.getAttribute("data-votd-copy"))
        .then(() => {
          copyButton.classList.add("is-copied")
          if (label) label.textContent = config.i18n.copiedBtn
          speak(config.i18n.copied)
          clearTimeout(resetTimer)
          resetTimer = setTimeout(() => {
            copyButton.classList.remove("is-copied")
            if (label) label.textContent = original
          }, 2000)
        })
        .catch(() => speak(config.i18n.copyFailed))
    })
  }
})()
