import type { FC } from 'react'

import { cn } from '@utils/cn'

import styles from './MobilePage.module.css'

interface MobilePageProps {}

export const MobilePage: FC<MobilePageProps> = () => {
	return (
		<div className={styles.pageWrapper}>
			<div className={cn('tw-container', styles.page)}>
				<h1>This page is available on a larger screen</h1>
				<span>Please open Hevvi on a computer or tablet</span>
			</div>
		</div>
	)
}
