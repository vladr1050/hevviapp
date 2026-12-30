import { type FC } from 'react'

import { OrderType, ShortOrderType } from '@config/constants'
import { RequestsCarrier } from './components/RequestsCarrier/RequestsCarrier'
import { RequestsUser } from './components/RequestsUser/RequestsUser'

interface RequestsPageProps {
	title: string
	isCarrier?: boolean
	orders: ShortOrderType[]
	ordersCarrier: OrderType[]
}

export const RequestsPage: FC<RequestsPageProps> = (props) => {
	const { title, orders, isCarrier, ordersCarrier } = props

	if (isCarrier) return <RequestsCarrier title={title} ordersCarrier={ordersCarrier} />

	return <RequestsUser orders={orders} />
}
