import {StrictMode} from 'react'
import {createRoot} from 'react-dom/client'
import {StoreProvider} from '@/store/StoreProvider'
import {ToastContainer} from 'react-toastify'
import { GoogleOAuthProvider } from '@react-oauth/google'

import '@fontsource-variable/golos-text'
import './index.css'
import App from './App.tsx'

createRoot(document.getElementById('root')!).render(
    <StrictMode>
        <StoreProvider>
            <GoogleOAuthProvider clientId={'1026970301384-bi5knnci1e5ngs3ga2au87squ9p3f2mv.apps.googleusercontent.com'}>
                <App />
            </GoogleOAuthProvider>

            <ToastContainer
                position="top-right"
                autoClose={1500}
                className="flex flex-col gap-1 my-2 min-w-50 p-2 "
                toastClassName={(props) =>
                    (props?.defaultClassName ?? "") +
                    " glass-border !bg-surface-raised !mb-0 !w-full !rounded-2xl !h-auto !p-3 !text-text-primary !flex !items-center !gap-0.5 !text-base !font-bold !select-none !min-h-12"
                }
                hideProgressBar={true}
                closeButton={false}
                draggable
                draggableDirection="x"
            />
        </StoreProvider>


    </StrictMode>,
)
