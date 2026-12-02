import { Head, Link } from '@inertiajs/react';
import AuthLayout from '../Auth/AuthLayout';

type Props = {
    retryAfterSeconds: number;
};

export default function TooManyRequests({ retryAfterSeconds }: Props) {
    return (
        <>
            <Head title="Too many requests" />
            <AuthLayout
                title="Too many requests"
                heading="Please wait a moment"
                description={`For your security, requests are limited. Try again in ${retryAfterSeconds} seconds.`}
            >
                <div className="auth-links">
                    <Link href="/login">Back to sign in</Link>
                </div>
            </AuthLayout>
        </>
    );
}
