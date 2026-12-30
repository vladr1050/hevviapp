import { type FC, useEffect, useState } from 'react'

import { WaitingListForm } from '@components/WaitingListForm/WaitingListForm'
import { apiFetchPublicTermsCurrent, type TermsCurrentResponse } from '@api/termsApi'
import { DeviceType, useDevice } from '@hooks/useDevice'
import { Button } from '@ui/Button/Button'
import { Modal } from '@ui/Modal/Modal'
import { cn } from '@utils/cn'

import { HeroVisual } from './components/HeroVisual'
import { ProductCarousel } from './components/ProductCarousel'
import { landingAssets } from './landingAssets'
import styles from './Landing.module.css'

interface LandingProps {
	device?: DeviceType
	registrationOpen?: boolean
	palletMaxWeightKg?: number
	palletHeightCm?: number
}

const scrollToEarlyAccess = () => {
	document.getElementById('early-access')?.scrollIntoView({ behavior: 'smooth', block: 'start' })
}

export const LandingPage: FC<LandingProps> = ({
	device,
	registrationOpen = false,
	palletMaxWeightKg = 900,
	palletHeightCm = 188,
}) => {
	const { isMobile } = useDevice(device)
	const [termsOpen, setTermsOpen] = useState(false)
	const [termsLoading, setTermsLoading] = useState(false)
	const [termsError, setTermsError] = useState<string | null>(null)
	const [termsData, setTermsData] = useState<TermsCurrentResponse | null>(null)

	useEffect(() => {
		if (window.location.hash !== '#early-access') {
			return
		}

		const scrollToHash = () => {
			document.getElementById('early-access')?.scrollIntoView({ block: 'start' })
		}

		scrollToHash()
		const frame = window.requestAnimationFrame(scrollToHash)
		const timer = window.setTimeout(scrollToHash, 120)

		return () => {
			window.cancelAnimationFrame(frame)
			window.clearTimeout(timer)
		}
	}, [])

	useEffect(() => {
		const openTerms = () => setTermsOpen(true)
		document.addEventListener('hevvi:open-terms', openTerms)
		const button = document.querySelector('[data-footer-terms][data-terms-mode="react"]')
		button?.addEventListener('click', openTerms)

		return () => {
			document.removeEventListener('hevvi:open-terms', openTerms)
			button?.removeEventListener('click', openTerms)
		}
	}, [])

	useEffect(() => {
		if (!termsOpen) {
			return
		}

		let cancelled = false

		;(async () => {
			setTermsLoading(true)
			setTermsError(null)
			setTermsData(null)

			try {
				const data = await apiFetchPublicTermsCurrent('sender')
				if (!cancelled) {
					setTermsData(data)
				}
			} catch (e) {
				if (!cancelled) {
					setTermsError(e instanceof Error ? e.message : 'Could not load terms.')
				}
			} finally {
				if (!cancelled) {
					setTermsLoading(false)
				}
			}
		})()

		return () => {
			cancelled = true
		}
	}, [termsOpen])

	return (
		<div className={cn(styles.page, { [styles.mobile]: isMobile })}>
			<main className={styles.main}>
				<section className={styles.heroSection}>
					<div className={styles.heroShell}>
						<header className={styles.heroHeader}>
							<a href="/" className={styles.logoLink} aria-label="Hevvi home">
								<img src={landingAssets.logo} alt="Hevvi" className={styles.logo} width={71} height={19} />
							</a>

							<div className={styles.heroNav}>
								<a href="tel:+37126166597" className={styles.heroContact}>
									+371 26166597
								</a>
								<a href="mailto:support@hevvi.app" className={styles.heroContact}>
									support@hevvi.app
								</a>
								{registrationOpen ? (
									<a href="/registration" className={styles.headerCta}>
										Registration
									</a>
								) : (
									<button type="button" className={styles.headerCta} onClick={scrollToEarlyAccess}>
										Get early access
									</button>
								)}
								<a href="/login" className={styles.loginLink} aria-label="Login">
									<span>Login</span>
									<img src={landingAssets.loginIcon} alt="" className={styles.loginIcon} width={32} height={32} />
								</a>
							</div>
						</header>

						<div className={styles.heroCard}>
							<div className={styles.heroBody}>
								<div className={styles.heroCopy}>
									<h1 className={styles.heroTitle}>
										Heavy cargo,
										<br />
										delivered in 48{'\u00A0'}hours.
									</h1>
									<p className={styles.heroSubtitle}>
										Order cargo from 45 kg to 32 t in LV, LT and EE, within each country and between them — as easy as booking a taxi ride.
									</p>
									<Button type="button" className={styles.heroCta} onClick={scrollToEarlyAccess}>
										Get early access
									</Button>
								</div>

								<img
									src={landingAssets.heroFeatures}
									alt=""
									className={styles.heroFeatures}
									width={490}
									height={48}
									loading="eager"
									aria-hidden="true"
								/>

								<div className={styles.heroVisual}>
									<HeroVisual />
								</div>
							</div>
						</div>
					</div>
				</section>

				<ProductCarousel palletMaxWeightKg={palletMaxWeightKg} palletHeightCm={palletHeightCm} />

				<section id="early-access" className={styles.registration}>
					<div className={styles.registrationWrap}>
						<div className={styles.registrationHeader}>
							<h2>Claim your early access</h2>
							<p>
								We are onboarding early users and testing the platform with real shipments in
								LV, LT and EE. Apply below and we&apos;ll be in touch.
							</p>
						</div>

						<div className={styles.registrationPanel}>
							<div className={styles.registrationBanner}>
								<img
									src={landingAssets.registrationTrucks}
									alt=""
									className={styles.registrationImage}
									width={708}
									height={514}
									loading="lazy"
								/>
							</div>
							<div className={styles.registrationFormCard}>
								<WaitingListForm variant="landing" />
							</div>
						</div>
					</div>
				</section>
			</main>

			<Modal isOpen={termsOpen} onClose={() => setTermsOpen(false)} maxWidth="min(92vw, 720px)">
				<div className={styles.termsModal}>
					<h2>Terms & Conditions</h2>
					{termsLoading && <p>Loading…</p>}
					{termsError && <p className={styles.termsError}>{termsError}</p>}
					{!termsLoading && !termsError && termsData?.html ? (
						<div
							className={styles.termsBody}
							dangerouslySetInnerHTML={{ __html: termsData.html }}
						/>
					) : null}
				</div>
			</Modal>
		</div>
	)
}
