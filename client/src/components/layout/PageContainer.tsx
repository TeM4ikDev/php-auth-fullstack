import { useStore } from "@/store/root.store"
import { cn } from "@/utils/cn"
import { ArrowLeft, LogOut } from "lucide-react"
import React, { type ReactNode } from "react"
import { useNavigate } from "react-router-dom"
import { Block } from "../ui/Block"
import { Button } from "../ui/Button"
import { Loader } from "./Loader"
import { useLoaderHold } from "@/hooks/useLoaderHold"

interface PageContainerProps {
    title?: string
    children: ReactNode
    className?: string
    returnPage?: boolean
    loading?: boolean
    itemsStart?: boolean,
    needAuth?: boolean
}

export const PageContainer: React.FC<PageContainerProps> = ({ title, children, className, returnPage = false, loading = false, itemsStart = false, needAuth = false }) => {
    const navigate = useNavigate()
    const showLoader = useLoaderHold(loading)
    const { userStore: { user, isLoading } } = useStore()

    if (needAuth && !user && !isLoading) {
        return (
            <PageContainer itemsStart>
                <Block
                    title="You are not signed in"
                    icons={[<LogOut />]}
                    className="!max-w-[500px] mt-10 p-5 gap-5"
                    variant="darker"
                    titleCenter
                    mediumTitle
                >
                    <Button text="Go home" routeKey="HOME" />
                </Block>
            </PageContainer>
        )
    }

    return (
        <section
            className={cn(
                "mx-auto flex w-full max-w-6xl flex-1 flex-col items-center gap-4 px-4 py-4 *:w-full md:px-6 md:py-8",
                !itemsStart ? "justify-center" : "justify-start",
                className
            )}
        >
            {title && <h1 className="text-2xl font-bold text-text-primary md:text-3xl">{title}</h1>}

            {returnPage && (
                <div className="flex">
                    <Button color="ghost" widthMin text="Back" icon={<ArrowLeft className="h-4 w-4" />} onClick={() => navigate(-1)} />
                </div>
            )}


            {!showLoader ? children : <Loader />}
        </section>
    )
}
