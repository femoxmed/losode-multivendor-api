import React, { useMemo, useState } from 'react';

const API_BASE = 'http://localhost:8000/api';

const defaultForm = { email: 'admin@losode.test', password: 'Password123' };

function cardStyle() {
	return {
		background: '#fff',
		borderRadius: 16,
		padding: 20,
		boxShadow: '0 8px 24px rgba(0,0,0,0.08)',
		border: '1px solid #edf0f4',
	};
}

async function apiRequest(path, options = {}) {
	const response = await fetch(`${API_BASE}${path}`, {
		headers: {
			'Content-Type': 'application/json',
			...(options.token ? { Authorization: `Bearer ${options.token}` } : {}),
		},
		method: options.method || 'GET',
		body: options.body ? JSON.stringify(options.body) : undefined,
		credentials: 'include',
	});

	const data = await response.json().catch(() => ({}));

	if (!response.ok) {
		throw new Error(data.message || 'Request failed');
	}

	return data;
}

function StatCard({ label, value }) {
	return (
		<div style={cardStyle()}>
			<div style={{ fontSize: 14, color: '#64748b', marginBottom: 8 }}>
				{label}
			</div>
			<div style={{ fontSize: 28, fontWeight: 700 }}>{value}</div>
		</div>
	);
}

export default function App() {
	const [form, setForm] = useState(defaultForm);
	const [token, setToken] = useState('');
	const [user, setUser] = useState(null);
	const [dashboard, setDashboard] = useState(null);
	const [orders, setOrders] = useState([]);
	const [products, setProducts] = useState([]);
	const [users, setUsers] = useState([]);
	const [loading, setLoading] = useState(false);
	const [error, setError] = useState('');

	const authenticated = useMemo(() => Boolean(token), [token]);

	const handleLogin = async (event) => {
		event.preventDefault();
		setLoading(true);
		setError('');

		try {
			const result = await apiRequest('/login', {
				method: 'POST',
				body: form,
			});

			setToken(result.data.token);
			setUser(result.data.user);
		} catch (err) {
			setError(err.message);
		} finally {
			setLoading(false);
		}
	};

	const loadDashboard = async () => {
		setLoading(true);
		setError('');

		try {
			const [dashboardResponse, orderResponse, productResponse, userResponse] =
				await Promise.all([
					apiRequest('/admin/dashboard', { token }),
					apiRequest('/admin/orders', { token }),
					apiRequest('/admin/products', { token }),
					apiRequest('/admin/users', { token }),
				]);

			setDashboard(dashboardResponse.data);
			setOrders(orderResponse.data || []);
			setProducts(productResponse.data || []);
			setUsers(userResponse.data || []);
		} catch (err) {
			setError(err.message);
		} finally {
			setLoading(false);
		}
	};

	const logout = async () => {
		try {
			await apiRequest('/logout', { token, method: 'POST' });
		} catch (err) {
			setError(err.message);
		}

		setToken('');
		setUser(null);
		setDashboard(null);
		setOrders([]);
		setProducts([]);
		setUsers([]);
	};

	return (
		<div
			style={{
				minHeight: '100vh',
				background: '#f8fafc',
				color: '#0f172a',
				fontFamily: 'Inter, Arial, sans-serif',
			}}>
			<div style={{ maxWidth: 1200, margin: '0 auto', padding: 24 }}>
				<div
					style={{
						display: 'flex',
						justifyContent: 'space-between',
						alignItems: 'center',
						marginBottom: 24,
					}}>
					<div>
						<h1 style={{ margin: 0, fontSize: 32 }}>Losode Admin Dashboard</h1>
						<p style={{ color: '#64748b' }}>
							Administration console for vendors, products, orders, and platform
							health.
						</p>
					</div>
					{authenticated ? (
						<button
							onClick={logout}
							style={{
								padding: '10px 16px',
								borderRadius: 12,
								border: 'none',
								background: '#0f172a',
								color: '#fff',
							}}>
							Sign out
						</button>
					) : null}
				</div>

				{!authenticated ? (
					<div style={{ ...cardStyle(), maxWidth: 460, margin: '0 auto' }}>
						<h2 style={{ marginTop: 0 }}>Admin sign in</h2>
						<form onSubmit={handleLogin}>
							<label style={{ display: 'block', marginBottom: 12 }}>
								<div style={{ marginBottom: 6 }}>Email</div>
								<input
									value={form.email}
									onChange={(e) => setForm({ ...form, email: e.target.value })}
									style={{
										width: '100%',
										padding: 12,
										borderRadius: 12,
										border: '1px solid #cbd5e1',
									}}
								/>
							</label>
							<label style={{ display: 'block', marginBottom: 12 }}>
								<div style={{ marginBottom: 6 }}>Password</div>
								<input
									type='password'
									value={form.password}
									onChange={(e) =>
										setForm({ ...form, password: e.target.value })
									}
									style={{
										width: '100%',
										padding: 12,
										borderRadius: 12,
										border: '1px solid #cbd5e1',
									}}
								/>
							</label>
							<button
								disabled={loading}
								type='submit'
								style={{
									width: '100%',
									padding: 12,
									borderRadius: 12,
									border: 'none',
									background: '#2563eb',
									color: '#fff',
									fontWeight: 700,
								}}>
								{loading ? 'Signing in...' : 'Sign in'}
							</button>
						</form>
						<p style={{ color: '#64748b', marginTop: 16 }}>
							Seeded credentials: admin@losode.test / Password123
						</p>
						{error ? <p style={{ color: '#b91c1c' }}>{error}</p> : null}
					</div>
				) : (
					<>
						<div
							style={{
								...cardStyle(),
								marginBottom: 24,
								display: 'flex',
								justifyContent: 'space-between',
								alignItems: 'center',
							}}>
							<div>
								<strong>{user?.name}</strong>
								<div style={{ color: '#64748b' }}>{user?.email}</div>
							</div>
							<button
								onClick={loadDashboard}
								style={{
									padding: '10px 16px',
									borderRadius: 12,
									border: 'none',
									background: '#2563eb',
									color: '#fff',
								}}>
								{loading ? 'Refreshing...' : 'Refresh data'}
							</button>
						</div>

						{error ? <p style={{ color: '#b91c1c' }}>{error}</p> : null}

						{dashboard ? (
							<>
								<div
									style={{
										display: 'grid',
										gridTemplateColumns: 'repeat(auto-fit, minmax(180px, 1fr))',
										gap: 16,
										marginBottom: 24,
									}}>
									<StatCard label='Vendors' value={dashboard.vendors} />
									<StatCard label='Products' value={dashboard.products} />
									<StatCard
										label='Active Products'
										value={dashboard.active_products}
									/>
									<StatCard
										label='Low Stock'
										value={dashboard.low_stock_products}
									/>
									<StatCard label='Orders' value={dashboard.orders} />
									<StatCard label='Revenue' value={dashboard.revenue} />
								</div>

								<div
									style={{
										display: 'grid',
										gridTemplateColumns: '1.3fr 1fr',
										gap: 16,
									}}>
									<div style={cardStyle()}>
										<h3>Recent orders</h3>
										<div style={{ overflowX: 'auto' }}>
											<table
												style={{ width: '100%', borderCollapse: 'collapse' }}>
												<thead>
													<tr>
														<th align='left'>ID</th>
														<th align='left'>Product</th>
														<th align='left'>Qty</th>
														<th align='left'>Total</th>
														<th align='left'>Status</th>
													</tr>
												</thead>
												<tbody>
													{orders.map((order) => (
														<tr key={order.id}>
															<td style={{ padding: '8px 0' }}>{order.id}</td>
															<td>{order.product_id}</td>
															<td>{order.quantity}</td>
															<td>{order.total_price}</td>
															<td>{order.status}</td>
														</tr>
													))}
												</tbody>
											</table>
										</div>
									</div>

									<div style={cardStyle()}>
										<h3>Users</h3>
										<ul style={{ paddingLeft: 18 }}>
											{users.map((account) => (
												<li key={account.id} style={{ marginBottom: 8 }}>
													{account.name} — {account.role}
												</li>
											))}
										</ul>
										<h3>Products</h3>
										<ul style={{ paddingLeft: 18 }}>
											{products.slice(0, 8).map((product) => (
												<li key={product.id} style={{ marginBottom: 8 }}>
													{product.name} — {product.status} — stock{' '}
													{product.stock_quantity}
												</li>
											))}
										</ul>
									</div>
								</div>
							</>
						) : (
							<div style={cardStyle()}>
								<p>
									Sign in completed. Click <strong>Refresh data</strong> to load
									the dashboard.
								</p>
							</div>
						)}
					</>
				)}
			</div>
		</div>
	);
}
