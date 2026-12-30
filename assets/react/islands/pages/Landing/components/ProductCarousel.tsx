import { type FC, useCallback, useEffect, useRef, useState } from 'react'

import { cn } from '@utils/cn'

import { CarouselSlide1Visual } from './CarouselSlide1Visual'
import { CarouselSlide2Visual } from './CarouselSlide2Visual'
import { CarouselSlide3Visual } from './CarouselSlide3Visual'
import { landingAssets, landingSlides } from '../landingAssets'
import styles from './ProductCarousel.module.css'

const AUTOPLAY_MS = 5000

interface ProductCarouselProps {
	palletMaxWeightKg?: number
	palletHeightCm?: number
}

export const ProductCarousel: FC<ProductCarouselProps> = ({
	palletMaxWeightKg = 900,
	palletHeightCm = 188,
}) => {
	const slides = landingSlides(palletMaxWeightKg, palletHeightCm)
	const [active, setActive] = useState(0)
	const sectionRef = useRef<HTMLElement>(null)
	const [isVisible, setIsVisible] = useState(false)
	const manualUntilRef = useRef(0)

	const goNext = useCallback(() => {
		setActive((prev) => (prev + 1) % slides.length)
	}, [slides.length])

	const handleNext = useCallback(() => {
		manualUntilRef.current = Date.now() + AUTOPLAY_MS
		goNext()
	}, [goNext])

	useEffect(() => {
		const node = sectionRef.current
		if (!node) {
			return
		}

		const observer = new IntersectionObserver(
			([entry]) => setIsVisible(entry.isIntersecting),
			{ threshold: 0.35 }
		)
		observer.observe(node)

		return () => observer.disconnect()
	}, [])

	useEffect(() => {
		if (!isVisible) {
			return
		}

		const timer = window.setInterval(() => {
			if (Date.now() < manualUntilRef.current) {
				return
			}
			goNext()
		}, AUTOPLAY_MS)

		return () => window.clearInterval(timer)
	}, [isVisible, goNext])

	const slide = slides[active]

	return (
		<section ref={sectionRef} className={styles.section} aria-label="How does it work">
			<h2 className={styles.title}>How does it work?</h2>

			<div className={styles.track}>
				<div className={styles.slide}>
					<div
						className={cn(
							styles.visual,
							slide.stageClass === 'stageSlide1' && styles.visualSlide1,
							slide.stageClass === 'stageSlide2' && styles.visualSlide2,
							slide.stageClass === 'stageSlide3' && styles.visualSlide3
						)}
					>
						{slide.stageClass === 'stageSlide1' ? (
							<CarouselSlide1Visual />
						) : slide.stageClass === 'stageSlide2' ? (
							<CarouselSlide2Visual />
						) : (
							<CarouselSlide3Visual />
						)}
					</div>

					<div className={styles.copy}>
						<div className={styles.stepRow}>
							<span className={styles.step}>{slide.step}</span>
							<button
								type="button"
								className={styles.nextButtonMobile}
								aria-label="Next slide"
								onClick={handleNext}
							>
								<img src={landingAssets.carouselArrow} alt="" className={styles.nextIcon} />
							</button>
						</div>

						<div className={styles.textBlock}>
							<span className={cn(styles.step, styles.stepDesktop)}>{slide.step}</span>
							<h3>{slide.title}</h3>
							<p>{slide.description}</p>
						</div>

						<div className={styles.slideNav}>
							<div className={styles.indicators} aria-hidden="true">
								{slides.map((item, index) => (
									<span
										key={item.step}
										className={cn(styles.indicator, {
											[styles.indicatorActive]: index === active,
										})}
									/>
								))}
							</div>
							<button
								type="button"
								className={styles.nextButton}
								aria-label="Next slide"
								onClick={handleNext}
							>
								<img src={landingAssets.carouselArrow} alt="" className={styles.nextIcon} />
							</button>
						</div>
					</div>
				</div>
			</div>
		</section>
	)
}
